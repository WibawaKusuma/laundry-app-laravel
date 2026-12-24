<?php

namespace Tests\Feature;

use App\Actions\Tenant\CreateTransactionAction;
use App\Actions\Tenant\ProcessPaymentAction;
use App\Actions\Tenant\UpdateOrderStatusAction;
use App\Http\Controllers\Tenant\PromoController;
use App\Http\Requests\Tenant\PromoRequest;
use App\Models\Promo;
use App\Services\BenefitCalculatorService;
use App\Services\PromoConflictService;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use RuntimeException;
use Tests\TestCase;

/**
 * Berjalan di SQLite memori dengan skema minimal, tanpa menyentuh database tenant.
 */
class PromoBillingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', DB::getDriverName());
        DB::connection()->getPdo()->sqliteCreateFunction('pg_advisory_xact_lock', fn () => null, 1);

        $this->table('branches', ['name', 'slug']);
        $this->table('categories', ['name']);
        $this->table('service_types', ['name']);
        $this->table('units', ['name']);
        $this->table('configs', ['key', 'value']);
        $this->table('users', ['name', 'branch_id']);
        $this->table('payment_methods', ['name', 'is_cash', 'is_active']);
        $this->table('packages', ['name', 'category_id', 'service_type_id', 'unit_id', 'price', 'duration_hours']);
        $this->table('customers', ['branch_id', 'name', 'phone', 'customer_type', 'is_active']);
        $this->table('cash_shifts', ['branch_id', 'user_id', 'status']);
        $this->table('promo_branches', ['promo_id', 'branch_id']);
        $this->table('promo_categories', ['promo_id', 'category_id']);
        $this->table('promo_service_types', ['promo_id', 'service_type_id']);
        $this->table('promos', [
            'name', 'description', 'discount_type', 'discount_value', 'max_discount_amount', 'min_order_amount',
            'apply_to_all_branches', 'apply_to_all_categories', 'apply_to_all_service_types',
            'start_at', 'end_at', 'is_active', 'created_by',
        ]);
        $this->table('transactions', [
            'branch_id', 'invoice_code', 'idempotency_key', 'customer_id', 'customer_type', 'customer_name_snapshot',
            'customer_phone_snapshot', 'entry_date', 'deadline', 'payment_date', 'completion_date', 'pickup_date',
            'payment_status', 'status', 'rack_location', 'total_pieces', 'perfume_name', 'payment_method_id',
            'cashier_id', 'subtotal_normal', 'discount_total', 'promo_id', 'promo_name_snapshot', 'grand_total',
            'paid_amount', 'change_amount', 'remaining_balance',
        ]);
        $this->table('transaction_details', [
            'transaction_id', 'package_id', 'package_name_snapshot', 'category_name_snapshot', 'unit_name_snapshot',
            'qty', 'price', 'discount_amount', 'subtotal', 'piece_count', 'customer_notes', 'is_cancelled',
        ]);
        $this->table('transaction_payments', [
            'transaction_id', 'branch_id', 'cash_shift_id', 'cashier_id', 'payment_type', 'amount', 'tendered',
            'change_due', 'payment_method_id', 'payment_method_name_snapshot', 'reference_number', 'notes', 'is_void', 'paid_at',
        ]);
        $this->table('order_status_logs', ['transaction_id', 'from_status', 'to_status', 'rack_location', 'notes', 'user_id']);

        DB::table('branches')->insert(['id' => 1, 'name' => 'Pusat', 'slug' => 'pusat']);
        DB::table('categories')->insert(['id' => 1, 'name' => 'Kiloan']);
        DB::table('units')->insert(['id' => 1, 'name' => 'kg']);
        DB::table('users')->insert(['id' => 1, 'name' => 'Kasir', 'branch_id' => 1]);
        DB::table('payment_methods')->insert(['id' => 1, 'name' => 'Cash', 'is_cash' => 1, 'is_active' => 1]);
        DB::table('packages')->insert(['id' => 1, 'name' => 'Reguler', 'category_id' => 1, 'unit_id' => 1, 'price' => 7000, 'duration_hours' => 48]);
    }

    public function test_fully_discounted_order_is_paid_and_can_be_handed_over(): void
    {
        $this->promo(['discount_type' => 'fixed', 'discount_value' => 20000]);

        $trx = $this->checkout(['payment_status' => 'belum_lunas', 'expected_total' => 0])['transaction'];

        $this->assertSame('lunas', $trx->payment_status);
        $this->assertEquals(0, $trx->grand_total);
        $this->assertEquals(0, DB::table('transaction_payments')->count());

        $result = app(UpdateOrderStatusAction::class)->execute((int) $trx->id, 'selesai', 1, null, null, 1);
        $this->assertSame('selesai', $result['status']);
    }

    public function test_old_unpaid_zero_total_order_can_be_settled(): void
    {
        $id = DB::table('transactions')->insertGetId([
            'branch_id' => 1, 'payment_status' => 'belum_lunas', 'status' => 'siap_diambil',
            'grand_total' => 0, 'paid_amount' => 0, 'remaining_balance' => 0,
        ]);

        $result = app(ProcessPaymentAction::class)->execute($id, 1, 0, 1, 1, null, true);

        $this->assertSame('lunas', $result['payment_status']);
        $this->assertTrue($result['order_completed']);
        $this->assertEquals(0, DB::table('transaction_payments')->count());
    }

    public function test_zero_payment_is_rejected_when_a_balance_remains(): void
    {
        DB::table('payment_methods')->insert(['id' => 2, 'name' => 'QRIS', 'is_cash' => 0, 'is_active' => 1]);
        $trx = $this->checkout(['payment_status' => 'belum_lunas'])['transaction'];

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('lebih dari Rp 0');
        app(ProcessPaymentAction::class)->execute((int) $trx->id, 2, 0, 1, 1);
    }

    public function test_checkout_is_rejected_when_cashier_total_is_outdated(): void
    {
        $this->promo(['discount_type' => 'percentage', 'discount_value' => 50]);

        try {
            $this->checkout(['payment_status' => 'belum_lunas', 'expected_total' => 14000]);
            $this->fail('Total lama harus ditolak.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('Rp 7.000', $e->getMessage());
        }
        $this->assertEquals(0, DB::table('transactions')->count());

        $trx = $this->checkout(['payment_status' => 'belum_lunas', 'expected_total' => 7000])['transaction'];
        $this->assertSame('belum_lunas', $trx->payment_status);
        $this->assertEquals(7000, $trx->remaining_balance);
    }

    public function test_resending_a_saved_order_returns_it_after_the_promo_ends(): void
    {
        $promo = $this->promo(['discount_type' => 'percentage', 'discount_value' => 50]);
        $data = ['payment_status' => 'belum_lunas', 'expected_total' => 7000, 'idempotency_key' => 'abc'];
        $first = $this->checkout($data)['transaction'];

        $promo->update(['is_active' => false]);

        $this->assertEquals($first->id, $this->checkout($data)['transaction']->id);
        $this->assertEquals(1, DB::table('transactions')->count());
    }

    public function test_promo_lookup_failure_is_not_hidden(): void
    {
        Schema::drop('promos');
        $this->expectException(QueryException::class);

        app(BenefitCalculatorService::class)->calculate([['price' => 7000, 'qty' => 1]], null, false, null, 1);
    }

    public function test_promo_needs_a_target_when_not_applied_to_all(): void
    {
        $base = [
            'name' => 'Natal', 'discount_type' => 'percentage', 'discount_value' => 10,
            'start_date' => '2026-12-25', 'end_date' => '2026-12-26',
        ];
        $errors = fn (array $data) => Validator::make($base + $data, (new PromoRequest)->rules())->errors()->keys();

        foreach (['branches' => 'branch_ids', 'categories' => 'category_ids'] as $scope => $field) {
            $this->assertSame([$field], $errors(["apply_to_all_{$scope}" => false, $field => []]));
            $this->assertSame([], $errors(["apply_to_all_{$scope}" => false, $field => [1]]));
            $this->assertSame([], $errors(["apply_to_all_{$scope}" => true, $field => []]));
        }
        $this->assertSame(['service_type_ids'], $errors(['apply_to_all_service_types' => false, 'service_type_ids' => []]));
    }

    public function test_promo_is_not_left_half_saved(): void
    {
        $request = \Mockery::mock(PromoRequest::class);
        $request->shouldReceive('validated')->andReturn([
            'name' => 'Natal', 'discount_type' => 'percentage', 'discount_value' => 10,
            'start_date' => '2026-12-25', 'end_date' => '2026-12-26',
        ]);
        $request->shouldReceive('user')->andReturn(null);
        $service = \Mockery::mock(PromoConflictService::class)->makePartial();
        $service->shouldReceive('syncRelations')->andThrow(new RuntimeException('putus'));

        try {
            app(PromoController::class)->store($request, $service);
            $this->fail('Kegagalan sync harus diteruskan.');
        } catch (RuntimeException) {
            $this->assertEquals(0, DB::table('promos')->count());
        }
    }

    public function test_edit_form_receives_the_local_start_date(): void
    {
        $this->promo(['start_at' => '2026-12-25 00:00:00', 'end_at' => '2026-12-26 23:59:59']);
        config(['app.timezone' => 'Asia/Makassar']);

        $response = app(PromoController::class)->index()->toResponse(
            tap(request(), fn ($r) => $r->headers->set('X-Inertia', 'true'))
        );
        $promo = $response->getData(true)['props']['promos'][0];

        $this->assertSame('2026-12-25', $promo['start_date']);
        $this->assertSame('2026-12-26', $promo['end_date']);
    }

    public function test_business_rejections_reach_the_cashier_as_422(): void
    {
        Route::post('/_test/tolak', fn () => throw new DomainException('Uang kurang'));

        $this->postJson('/_test/tolak')->assertStatus(422)->assertJson(['message' => 'Uang kurang']);
    }

    private function promo(array $data): Promo
    {
        return Promo::create($data + [
            'name' => 'Promo Tes', 'discount_type' => 'percentage', 'discount_value' => 10, 'min_order_amount' => 0,
            'apply_to_all_branches' => true, 'apply_to_all_categories' => true, 'apply_to_all_service_types' => true,
            'start_at' => now()->subDay(), 'end_at' => now()->addDay(), 'is_active' => true,
        ]);
    }

    private function checkout(array $data): array
    {
        return app(CreateTransactionAction::class)->execute($data + [
            'branch_id' => 1, 'customer_name' => 'Budi', 'items' => [['package_id' => 1, 'qty' => 2]],
        ], 1);
    }

    private function table(string $name, array $columns): void
    {
        Schema::create($name, function ($table) use ($columns) {
            $table->id();
            foreach ($columns as $column) {
                $table->string($column)->nullable();
            }
            $table->timestamps();
        });
    }
}
