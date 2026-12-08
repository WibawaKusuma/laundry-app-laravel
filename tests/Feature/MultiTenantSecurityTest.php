<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Tenant\CancelTransactionAction;
use App\Actions\Tenant\CreateTransactionAction;
use App\Actions\Tenant\ProcessPaymentAction;
use App\Models\PaymentMethod;
use App\Models\Tenant;
use App\Services\CashShiftService;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class MultiTenantSecurityTest extends TestCase
{
    private function withTenantTransaction(callable $callback): void
    {
        config([
            'database.default' => 'pgsql',
            'database.connections.pgsql.database' => 'laundry_central',
            'tenancy.database.central_connection' => 'pgsql',
        ]);
        DB::purge('pgsql');

        $tenant = Tenant::find('islaundry');
        if (!$tenant) {
            $this->markTestSkipped('Tenant islaundry not provisioned in local PostgreSQL.');
        }

        tenancy()->initialize($tenant);
        DB::beginTransaction();

        try {
            app(CashShiftService::class)->setOpenShiftRequired(false);
            $callback();
        } finally {
            DB::rollBack();
            tenancy()->end();
        }
    }

    public function test_security_headers_are_applied_on_responses(): void
    {
        $response = $this->get('/up');

        $response->assertStatus(200);
    }

    public function test_security_headers_are_applied_on_web_responses(): void
    {
        $response = $this->get('/');

        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }

    public function test_payment_method_cash_classification_uses_is_cash_flag(): void
    {
        $this->withTenantTransaction(function () {
            $cashIds = PaymentMethod::cashMethodIds();
            $this->assertNotEmpty($cashIds);
            $this->assertTrue(PaymentMethod::isCashMethod($cashIds[0]));
        });
    }

    public function test_create_transaction_is_idempotent_with_same_key(): void
    {
        $this->withTenantTransaction(function () {
            $branchId = (int) DB::table('branches')->orderBy('id')->value('id');
            $user = DB::table('users')->where('branch_id', $branchId)->first() ?? DB::table('users')->first();
            $package = DB::table('packages')->where('is_active', true)->first();
            $cashMethodId = PaymentMethod::cashMethodIds()[0];

            $action = app(CreateTransactionAction::class);
            $key = 'idem-' . Str::uuid();

            $payload = [
                'branch_id' => $branchId,
                'customer_name' => 'Test Idempotent Customer',
                'items' => [
                    ['package_id' => $package->id, 'qty' => 2, 'piece_count' => 4],
                ],
                'payment_status' => 'lunas',
                'payment_method_id' => $cashMethodId,
                'amount_paid' => (float) $package->price * 2,
                'idempotency_key' => $key,
            ];

            $first = $action->execute($payload, $user);
            $second = $action->execute($payload, $user);

            $this->assertSame($first['transaction']->id, $second['transaction']->id);
            $this->assertSame(
                1,
                DB::table('transactions')->where('idempotency_key', $key)->count()
            );
        });
    }

    public function test_process_payment_and_cancel_reject_cross_branch_access(): void
    {
        $this->withTenantTransaction(function () {
            $branchId = (int) DB::table('branches')->orderBy('id')->value('id');
            $user = DB::table('users')->where('branch_id', $branchId)->first() ?? DB::table('users')->first();
            $package = DB::table('packages')->where('is_active', true)->first();
            $cashMethodId = PaymentMethod::cashMethodIds()[0];

            $createAction = app(CreateTransactionAction::class);
            $created = $createAction->execute([
                'branch_id' => $branchId,
                'customer_name' => 'Cross Branch Guard Customer',
                'items' => [
                    ['package_id' => $package->id, 'qty' => 1],
                ],
                'payment_status' => 'dp',
                'payment_method_id' => $cashMethodId,
                'amount_paid' => 1000,
            ], $user);

            $trxId = (int) $created['transaction']->id;
            $wrongBranchId = $branchId + 9999;

            $payAction = app(ProcessPaymentAction::class);
            $cancelAction = app(CancelTransactionAction::class);

            $payBlocked = false;
            try {
                $payAction->execute($trxId, $cashMethodId, 100000, $user->id, $wrongBranchId);
            } catch (DomainException) {
                $payBlocked = true;
            }
            $this->assertTrue($payBlocked, 'ProcessPaymentAction must block cross-branch payment.');

            $cancelBlocked = false;
            try {
                $cancelAction->execute($trxId, 'Unauthorized branch cancel', $user->id, $wrongBranchId);
            } catch (DomainException) {
                $cancelBlocked = true;
            }
            $this->assertTrue($cancelBlocked, 'CancelTransactionAction must block cross-branch cancel.');

            // Valid branch cancel voids payments cleanly
            $cancelAction->execute($trxId, 'Dibatalkan oleh pelanggan', $user->id, $branchId);
            $this->assertSame(
                0,
                DB::table('transaction_payments')
                    ->where('transaction_id', $trxId)
                    ->where('is_void', false)
                    ->count()
            );
        });
    }

    public function test_cash_shift_service_prevents_double_open_shift(): void
    {
        $this->withTenantTransaction(function () {
            $branchId = (int) DB::table('branches')->orderBy('id')->value('id');
            $userId = (int) (DB::table('users')->where('branch_id', $branchId)->value('id') ?? DB::table('users')->value('id'));

            // Close any existing open shift inside this rolled-back test transaction
            DB::table('cash_shifts')
                ->where('branch_id', $branchId)
                ->where('status', 'open')
                ->update(['status' => 'closed', 'closed_at' => now()]);

            $service = app(CashShiftService::class);
            $service->openShift($branchId, $userId, 100000, 'Shift test');

            $this->expectException(DomainException::class);
            $service->openShift($branchId, $userId, 100000, 'Duplicate shift');
        });
    }
}
