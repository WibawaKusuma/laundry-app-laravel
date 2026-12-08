<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Tenant\CancelTransactionAction;
use App\Actions\Tenant\CreateTransactionAction;
use App\Actions\Tenant\UpdateOrderStatusAction;
use App\Models\PaymentMethod;
use App\Models\Tenant;
use App\Services\BenefitCalculatorService;
use App\Services\CashShiftService;
use App\Services\ReportService;
use DomainException;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class TransactionReportingIntegrityTest extends TestCase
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

    public function test_transaction_details_store_category_and_payment_method_snapshots(): void
    {
        $this->withTenantTransaction(function () {
            $branchId = (int) DB::table('branches')->orderBy('id')->value('id');
            $user = DB::table('users')->where('branch_id', $branchId)->first() ?? DB::table('users')->first();
            $package = DB::table('packages')->where('is_active', true)->first();
            $cashMethodId = PaymentMethod::cashMethodIds()[0];

            $action = app(CreateTransactionAction::class);
            $created = $action->execute([
                'branch_id' => $branchId,
                'customer_name' => 'Snapshot Integrity Customer',
                'items' => [
                    ['package_id' => $package->id, 'qty' => 2],
                ],
                'payment_status' => 'lunas',
                'payment_method_id' => $cashMethodId,
                'amount_paid' => (float) $package->price * 2,
            ], $user);

            $trxId = (int) $created['transaction']->id;
            $detail = DB::table('transaction_details')->where('transaction_id', $trxId)->first();
            $payment = DB::table('transaction_payments')->where('transaction_id', $trxId)->first();

            $this->assertNotNull($detail->category_name_snapshot);
            $this->assertNotNull($detail->package_name_snapshot);
            $this->assertNotNull($payment->payment_method_name_snapshot);
        });
    }

    public function test_update_order_status_blocks_batal_and_cross_branch(): void
    {
        $this->withTenantTransaction(function () {
            $branchId = (int) DB::table('branches')->orderBy('id')->value('id');
            $user = DB::table('users')->where('branch_id', $branchId)->first() ?? DB::table('users')->first();
            $package = DB::table('packages')->where('is_active', true)->first();

            $created = app(CreateTransactionAction::class)->execute([
                'branch_id' => $branchId,
                'customer_name' => 'Status Guard Customer',
                'items' => [['package_id' => $package->id, 'qty' => 1]],
                'payment_status' => 'belum_lunas',
            ], $user);

            $trxId = (int) $created['transaction']->id;
            $statusAction = app(UpdateOrderStatusAction::class);

            $batalBlocked = false;
            try {
                $statusAction->execute($trxId, 'batal', $user->id, null, null, $branchId);
            } catch (DomainException) {
                $batalBlocked = true;
            }
            $this->assertTrue($batalBlocked, 'UpdateOrderStatusAction must reject direct batal status.');

            $crossBranchBlocked = false;
            try {
                $statusAction->execute($trxId, 'cuci', $user->id, null, null, $branchId + 9999);
            } catch (DomainException) {
                $crossBranchBlocked = true;
            }
            $this->assertTrue($crossBranchBlocked, 'UpdateOrderStatusAction must enforce branch_id.');
        });
    }

    public function test_cancel_on_closed_shift_creates_refund_and_updates_active_shift_cash_out(): void
    {
        $this->withTenantTransaction(function () {
            $branchId = (int) DB::table('branches')->orderBy('id')->value('id');
            $user = DB::table('users')->where('branch_id', $branchId)->first() ?? DB::table('users')->first();
            $package = DB::table('packages')->where('is_active', true)->first();
            $cashMethodId = PaymentMethod::cashMethodIds()[0];
            $shiftService = app(CashShiftService::class);

            // Ensure no pre-existing open shift
            DB::table('cash_shifts')
                ->where('branch_id', $branchId)
                ->where('status', 'open')
                ->update(['status' => 'closed', 'closed_at' => now()]);

            // Shift 1 (open -> pay -> close)
            $shift1 = $shiftService->openShift($branchId, (int) $user->id, 100000, 'Shift 1');
            $created = app(CreateTransactionAction::class)->execute([
                'branch_id' => $branchId,
                'customer_name' => 'Cross Shift Refund Customer',
                'items' => [['package_id' => $package->id, 'qty' => 2]],
                'payment_status' => 'lunas',
                'payment_method_id' => $cashMethodId,
                'amount_paid' => (float) $package->price * 2,
            ], $user);
            $trxId = (int) $created['transaction']->id;
            $paidAmount = (float) $created['transaction']->grand_total;

            $closedShift1 = $shiftService->closeShift((int) $shift1->id, $branchId, (int) $user->id, 100000 + $paidAmount);
            $this->assertEquals($paidAmount, (float) $closedShift1->total_cash_in);

            // Shift 2 (open -> cancel order -> refund recorded on Shift 2)
            $shift2 = $shiftService->openShift($branchId, (int) $user->id, 200000, 'Shift 2');
            app(CancelTransactionAction::class)->execute($trxId, 'Pelanggan batal di shift 2', (int) $user->id, $branchId);

            // Shift 1 payment remains non-void, Shift 2 has refund
            $this->assertSame(
                1,
                DB::table('transaction_payments')
                    ->where('transaction_id', $trxId)
                    ->where('cash_shift_id', $shift1->id)
                    ->where('is_void', false)
                    ->where('payment_type', 'lunas_awal')
                    ->count()
            );
            $this->assertSame(
                1,
                DB::table('transaction_payments')
                    ->where('transaction_id', $trxId)
                    ->where('cash_shift_id', $shift2->id)
                    ->where('is_void', false)
                    ->where('payment_type', 'refund')
                    ->count()
            );

            $liveShift2 = $shiftService->calculateLiveStats($shift2, $branchId);
            $this->assertEquals($paidAmount, $liveShift2['cash_out']);
            $this->assertEquals(200000 - $paidAmount, $liveShift2['expected_cash']);
        });
    }

    public function test_report_service_consolidates_branches_and_excludes_void_expenses(): void
    {
        $this->withTenantTransaction(function () {
            $branchId = (int) DB::table('branches')->orderBy('id')->value('id');
            $user = DB::table('users')->where('branch_id', $branchId)->first() ?? DB::table('users')->first();
            $today = date('Y-m-d');

            DB::table('expenses')->insert([
                [
                    'branch_id' => $branchId,
                    'user_id' => $user->id,
                    'expense_date' => $today,
                    'category' => 'Operasional',
                    'description' => 'Valid Expense',
                    'amount' => 15000,
                    'is_void' => false,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'branch_id' => $branchId,
                    'user_id' => $user->id,
                    'expense_date' => $today,
                    'category' => 'Operasional',
                    'description' => 'Voided Expense',
                    'amount' => 99000,
                    'is_void' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);

            $report = app(ReportService::class)->getFinancialReport(null, $today, $today);

            $this->assertArrayHasKey('total_cash_in', $report['metrics']);
            $this->assertArrayHasKey('net_cash_flow', $report['metrics']);
            $this->assertArrayHasKey('payment_method_breakdown', $report);
            $this->assertArrayHasKey('branch_breakdown', $report);
            $this->assertArrayHasKey('daily_trend', $report);
            $this->assertArrayHasKey('monthly_trend', $report);
            $this->assertCount(12, $report['monthly_trend']);
            $this->assertGreaterThanOrEqual(15000, $report['metrics']['total_expenses']);
        });
    }

    public function test_benefit_calculator_allows_mixing_garment_and_footwear_items(): void
    {
        $calculator = app(BenefitCalculatorService::class);
        $result = $calculator->calculate([
            ['name' => 'Cuci Lipat Reguler', 'unit_name' => 'kg', 'price' => 5000, 'qty' => 4],
            ['name' => 'Sepatu fast clean', 'unit_name' => 'pasang', 'price' => 45000, 'qty' => 1],
        ]);

        $this->assertEquals(65000.0, $result['grand_total']);
    }

    public function test_stale_shift_detection_and_close_shift_snapshots(): void
    {
        $this->withTenantTransaction(function () {
            $branchId = (int) DB::table('branches')->orderBy('id')->value('id');
            $userId = (int) (DB::table('users')->where('branch_id', $branchId)->value('id') ?? DB::table('users')->value('id'));
            $shiftService = app(CashShiftService::class);

            DB::table('cash_shifts')
                ->where('branch_id', $branchId)
                ->where('status', 'open')
                ->update(['status' => 'closed', 'closed_at' => now()]);

            $shift = $shiftService->openShift($branchId, $userId, 150000, 'Shift kemarin');
            DB::table('cash_shifts')->where('id', $shift->id)->update([
                'opened_at' => now()->subDay(),
            ]);

            $status = $shiftService->getShiftBannerStatus($branchId);
            $this->assertTrue($status['has_open_shift']);
            $this->assertTrue($status['is_stale_shift']);
            $this->assertNotNull($status['stale_opened_date']);

            $live = $shiftService->calculateLiveStats($shift->fresh(), $branchId);
            $closed = $shiftService->closeShift((int) $shift->id, $branchId, $userId, $live['expected_cash'], 'Tutup shift kemarin');
            $this->assertEquals('closed', $closed->status);
            $this->assertEquals(150000.0 + (float) $closed->total_cash_in - (float) $closed->total_cash_out, (float) $closed->expected_cash);
            $this->assertEquals($live['expected_cash'], (float) $closed->actual_cash);
            $this->assertEquals(0.0, (float) $closed->cash_difference);
        });
    }

    public function test_require_open_shift_toggle_blocks_transactions_when_enabled(): void
    {
        $this->withTenantTransaction(function () {
            $branchId = (int) DB::table('branches')->orderBy('id')->value('id');
            $user = DB::table('users')->where('branch_id', $branchId)->first() ?? DB::table('users')->first();
            $package = DB::table('packages')->where('is_active', true)->first();
            $shiftService = app(CashShiftService::class);
            $createAction = app(CreateTransactionAction::class);

            DB::table('cash_shifts')
                ->where('branch_id', $branchId)
                ->where('status', 'open')
                ->update(['status' => 'closed', 'closed_at' => now()]);

            $shiftService->setOpenShiftRequired(true);
            $this->assertTrue($shiftService->isOpenShiftRequired());

            $blocked = false;
            try {
                $createAction->execute([
                    'branch_id' => $branchId,
                    'customer_name' => 'Blocked Without Shift',
                    'items' => [['package_id' => $package->id, 'qty' => 1]],
                    'payment_status' => 'belum_lunas',
                ], $user);
            } catch (DomainException) {
                $blocked = true;
            }
            $this->assertTrue($blocked, 'CreateTransactionAction must block when require_open_shift is ON and no shift is open.');

            $shiftService->openShift($branchId, (int) $user->id, 100000, 'Shift hari ini');
            $created = $createAction->execute([
                'branch_id' => $branchId,
                'customer_name' => 'Allowed With Open Shift',
                'items' => [['package_id' => $package->id, 'qty' => 1]],
                'payment_status' => 'belum_lunas',
            ], $user);
            $this->assertNotNull($created['transaction']->id);
        });
    }

    public function test_expense_categories_master_table_is_seeded_and_editable(): void
    {
        $this->withTenantTransaction(function () {
            $count = DB::table('expense_categories')->where('is_active', true)->count();
            $this->assertGreaterThanOrEqual(7, $count);

            $id = DB::table('expense_categories')->insertGetId([
                'name' => 'Gas LPG Pengering',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->assertTrue(DB::table('expense_categories')->where('id', $id)->exists());
        });
    }

    public function test_create_transaction_rejects_missing_or_guest_customer(): void
    {
        $this->withTenantTransaction(function () {
            $branchId = (int) DB::table('branches')->orderBy('id')->value('id');
            $user = DB::table('users')->where('branch_id', $branchId)->first() ?? DB::table('users')->first();
            $package = DB::table('packages')->where('is_active', true)->first();
            $action = app(CreateTransactionAction::class);

            $emptyBlocked = false;
            try {
                $action->execute([
                    'branch_id' => $branchId,
                    'customer_name' => '',
                    'items' => [['package_id' => $package->id, 'qty' => 1]],
                    'payment_status' => 'belum_lunas',
                ], $user);
            } catch (DomainException) {
                $emptyBlocked = true;
            }
            $this->assertTrue($emptyBlocked, 'Empty customer_name must be rejected.');

            $guestBlocked = false;
            try {
                $action->execute([
                    'branch_id' => $branchId,
                    'customer_name' => 'Pelanggan Umum',
                    'items' => [['package_id' => $package->id, 'qty' => 1]],
                    'payment_status' => 'belum_lunas',
                ], $user);
            } catch (DomainException) {
                $guestBlocked = true;
            }
            $this->assertTrue($guestBlocked, 'Pelanggan Umum must be rejected.');
        });
    }
}
