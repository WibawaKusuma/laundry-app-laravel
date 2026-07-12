<?php

namespace Tests\Feature;

use App\Enums\BenefitType;
use App\Enums\PaymentStatus;
use App\Enums\PromotionType;
use App\Enums\TransactionStatus;
use App\Models\AppliedPromotion;
use App\Models\BillingSnapshot;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\LaundryPackage;
use App\Models\MemberPointLedger;
use App\Models\Transaction;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class LegacyImportCommandTest extends TestCase
{
    use RefreshDatabase;

    private string $legacyDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->legacyDatabase = storage_path('framework/testing-legacy-import.sqlite');

        if (file_exists($this->legacyDatabase)) {
            unlink($this->legacyDatabase);
        }

        touch($this->legacyDatabase);

        config()->set('database.connections.legacy_test', [
            'driver' => 'sqlite',
            'database' => $this->legacyDatabase,
            'prefix' => '',
            'foreign_key_constraints' => false,
        ]);

        DB::purge('legacy_test');
        $this->createLegacySchema();
        $this->seedLegacyRows();
    }

    protected function tearDown(): void
    {
        DB::purge('legacy_test');

        if (isset($this->legacyDatabase) && file_exists($this->legacyDatabase)) {
            unlink($this->legacyDatabase);
        }

        parent::tearDown();
    }

    public function test_it_imports_legacy_laundry_data_with_billing_snapshot_and_promo(): void
    {
        $this->artisan('legacy:import-laundry-data', ['--legacy-connection' => 'legacy_test'])
            ->assertExitCode(0);

        $customer = Customer::query()->where('legacy_id', 1)->firstOrFail();
        $this->assertSame('Pelanggan Test', $customer->name);
        $this->assertSame('085792443445', $customer->normalized_phone);
        $this->assertSame(3, $customer->points_balance);

        $this->assertSame(3, MemberPointLedger::query()->where('customer_id', $customer->id)->value('balance_after'));

        $package = LaundryPackage::query()->where('legacy_id', 6)->firstOrFail();
        $this->assertSame(6000, $package->price);
        $this->assertTrue($package->is_daily_promo_eligible);

        $transaction = Transaction::query()->where('legacy_id', 1)->firstOrFail();
        $this->assertSame('INV-20260712-000001', $transaction->invoice_code);
        $this->assertSame(TransactionStatus::Diambil, $transaction->status);
        $this->assertSame(PaymentStatus::SudahDibayar, $transaction->payment_status);
        $this->assertSame(1, $transaction->items()->count());

        $snapshot = BillingSnapshot::query()->where('transaction_id', $transaction->id)->firstOrFail();
        $this->assertSame(42000, $snapshot->subtotal_normal);
        $this->assertSame(6000, $snapshot->discount_total);
        $this->assertSame(36000, $snapshot->grand_total);
        $this->assertSame(BenefitType::PromoDaily, $snapshot->benefit_type);

        $promotion = AppliedPromotion::query()->where('transaction_id', $transaction->id)->firstOrFail();
        $this->assertSame(PromotionType::DailyLaundry, $promotion->type);
        $this->assertSame(6000, $promotion->discount_amount);

        $this->assertSame(10000, Expense::query()->sum('amount'));
    }

    private function createLegacySchema(): void
    {
        Schema::connection('legacy_test')->create('config', function (Blueprint $table): void {
            $table->integer('id')->primary();
            $table->string('config_key', 50);
            $table->text('config_value')->nullable();
        });

        Schema::connection('legacy_test')->create('m_kategori', function (Blueprint $table): void {
            $table->integer('id_kategori')->primary();
            $table->string('nama_kategori', 100);
        });

        Schema::connection('legacy_test')->create('m_metode_bayar', function (Blueprint $table): void {
            $table->integer('id')->primary();
            $table->string('nama', 50);
            $table->boolean('is_active')->default(true);
        });

        Schema::connection('legacy_test')->create('m_paket_laundry', function (Blueprint $table): void {
            $table->integer('id_paket_laundry')->primary();
            $table->integer('id_kategori')->nullable();
            $table->integer('id_tipe')->nullable();
            $table->string('nama_paket')->nullable();
            $table->integer('id_satuan')->nullable();
            $table->integer('harga')->nullable();
            $table->integer('durasi_jam')->nullable();
        });

        Schema::connection('legacy_test')->create('m_pelanggan', function (Blueprint $table): void {
            $table->integer('id')->primary();
            $table->string('nama')->nullable();
            $table->text('alamat')->nullable();
            $table->string('no_hp', 20)->nullable();
            $table->boolean('aktif')->default(true);
            $table->integer('poin_member')->default(0);
        });

        Schema::connection('legacy_test')->create('m_satuan', function (Blueprint $table): void {
            $table->integer('id_satuan')->primary();
            $table->string('nama_satuan', 50);
        });

        Schema::connection('legacy_test')->create('m_tipe', function (Blueprint $table): void {
            $table->integer('id_tipe')->primary();
            $table->string('nama_tipe', 100);
        });

        Schema::connection('legacy_test')->create('m_users', function (Blueprint $table): void {
            $table->integer('id')->primary();
            $table->string('username', 50);
            $table->string('password');
            $table->string('role', 20);
            $table->string('name', 100);
        });

        Schema::connection('legacy_test')->create('pengeluaran', function (Blueprint $table): void {
            $table->integer('id')->primary();
            $table->date('tgl_pengeluaran');
            $table->string('keterangan');
            $table->integer('nominal');
            $table->text('catatan')->nullable();
            $table->integer('id_user')->nullable();
        });

        Schema::connection('legacy_test')->create('transaksi', function (Blueprint $table): void {
            $table->integer('id')->primary();
            $table->string('kode_invoice', 20);
            $table->integer('id_pelanggan')->nullable();
            $table->dateTime('tgl_masuk')->nullable();
            $table->dateTime('batas_waktu')->nullable();
            $table->dateTime('tgl_selesai')->nullable();
            $table->dateTime('tgl_bayar')->nullable();
            $table->dateTime('tgl_diambil')->nullable();
            $table->string('status', 20)->nullable();
            $table->string('dibayar', 20)->nullable();
            $table->integer('id_metode_bayar')->nullable();
            $table->integer('id_user')->nullable();
            $table->dateTime('poin_diberikan_pada')->nullable();
            $table->boolean('reward_member_dipakai')->default(false);
            $table->float('reward_gratis_qty')->default(0);
            $table->integer('reward_potongan')->default(0);
            $table->boolean('promo_gratis_dipakai')->default(false);
            $table->float('promo_gratis_qty')->default(0);
            $table->integer('promo_gratis_potongan')->default(0);
            $table->text('promo_gratis_keterangan')->nullable();
            $table->string('aturan_promo_tipe', 50)->nullable();
            $table->float('aturan_promo_min_qty')->default(0);
            $table->float('aturan_promo_gratis_qty')->default(0);
            $table->string('aturan_promo_unit', 20)->nullable();
            $table->string('aturan_promo_label', 150)->nullable();
            $table->dateTime('batal_at')->nullable();
            $table->integer('batal_by')->nullable();
            $table->string('alasan_batal')->nullable();
            $table->integer('subtotal_normal')->default(0);
            $table->integer('diskon_total')->default(0);
            $table->integer('total_akhir')->default(0);
            $table->string('benefit_tipe', 50)->nullable();
            $table->text('benefit_keterangan')->nullable();
            $table->dateTime('snapshot_tagihan_at')->nullable();
        });

        Schema::connection('legacy_test')->create('transaksi_detail', function (Blueprint $table): void {
            $table->integer('id')->primary();
            $table->integer('id_transaksi')->nullable();
            $table->integer('id_paket')->nullable();
            $table->float('qty')->nullable();
            $table->integer('harga')->default(0);
            $table->text('keterangan')->nullable();
            $table->boolean('batal')->default(false);
            $table->dateTime('batal_at')->nullable();
            $table->integer('batal_by')->nullable();
            $table->string('alasan_batal')->nullable();
        });
    }

    private function seedLegacyRows(): void
    {
        DB::connection('legacy_test')->table('config')->insert([
            ['id' => 1, 'config_key' => 'company_name', 'config_value' => 'IS LAUNDRY'],
            ['id' => 14, 'config_key' => 'promo_daily_aktif', 'config_value' => '1'],
            ['id' => 15, 'config_key' => 'promo_daily_min_kg', 'config_value' => '7'],
            ['id' => 16, 'config_key' => 'promo_daily_gratis_qty', 'config_value' => '1'],
            ['id' => 17, 'config_key' => 'promo_daily_label', 'config_value' => 'Promo Daily Minimal 7 Kg Gratis 1 Kg'],
        ]);

        DB::connection('legacy_test')->table('m_kategori')->insert(['id_kategori' => 2, 'nama_kategori' => 'Outlet']);
        DB::connection('legacy_test')->table('m_tipe')->insert(['id_tipe' => 1, 'nama_tipe' => 'Cuci Komplit']);
        DB::connection('legacy_test')->table('m_satuan')->insert(['id_satuan' => 1, 'nama_satuan' => 'kg']);
        DB::connection('legacy_test')->table('m_metode_bayar')->insert(['id' => 1, 'nama' => 'Tunai', 'is_active' => 1]);
        DB::connection('legacy_test')->table('m_users')->insert([
            'id' => 1,
            'username' => 'admin',
            'password' => '$2y$04$gU.1eIFcQLbIzywlgoTHeeDOmejtmA1kf.B0azSzTAxRVVngI7YJa',
            'role' => 'admin',
            'name' => 'Administrator',
        ]);
        DB::connection('legacy_test')->table('m_pelanggan')->insert([
            'id' => 1,
            'nama' => 'Pelanggan Test',
            'alamat' => 'Darmasaba',
            'no_hp' => '85792443445',
            'aktif' => 1,
            'poin_member' => 3,
        ]);
        DB::connection('legacy_test')->table('m_paket_laundry')->insert([
            'id_paket_laundry' => 6,
            'id_kategori' => 2,
            'id_tipe' => 1,
            'nama_paket' => 'Reguler',
            'id_satuan' => 1,
            'harga' => 6000,
            'durasi_jam' => 48,
        ]);
        DB::connection('legacy_test')->table('pengeluaran')->insert([
            'id' => 1,
            'tgl_pengeluaran' => '2026-07-01',
            'keterangan' => 'Sabun laundry',
            'nominal' => 10000,
            'catatan' => null,
            'id_user' => 1,
        ]);
        DB::connection('legacy_test')->table('transaksi')->insert([
            'id' => 1,
            'kode_invoice' => 'INV-20260712-000001',
            'id_pelanggan' => 1,
            'tgl_masuk' => '2026-07-12 10:00:00',
            'batas_waktu' => '2026-07-14 10:00:00',
            'tgl_selesai' => null,
            'tgl_bayar' => '2026-07-12 11:00:00',
            'tgl_diambil' => '2026-07-12 11:05:00',
            'status' => 'Diambil',
            'dibayar' => 'Sudah Dibayar',
            'id_metode_bayar' => 1,
            'id_user' => 1,
            'poin_diberikan_pada' => '2026-07-12 11:00:00',
            'reward_member_dipakai' => 0,
            'reward_gratis_qty' => 0,
            'reward_potongan' => 0,
            'promo_gratis_dipakai' => 1,
            'promo_gratis_qty' => 1,
            'promo_gratis_potongan' => 6000,
            'promo_gratis_keterangan' => 'Promo Daily Minimal 7 Kg Gratis 1 Kg',
            'aturan_promo_tipe' => 'promo_daily',
            'aturan_promo_min_qty' => 7,
            'aturan_promo_gratis_qty' => 1,
            'aturan_promo_unit' => 'kg',
            'aturan_promo_label' => 'Promo Daily Minimal 7 Kg Gratis 1 Kg',
            'batal_at' => null,
            'batal_by' => null,
            'alasan_batal' => null,
            'subtotal_normal' => 42000,
            'diskon_total' => 6000,
            'total_akhir' => 36000,
            'benefit_tipe' => 'promo_daily',
            'benefit_keterangan' => 'Promo Daily Minimal 7 Kg Gratis 1 Kg',
            'snapshot_tagihan_at' => '2026-07-12 11:05:00',
        ]);
        DB::connection('legacy_test')->table('transaksi_detail')->insert([
            'id' => 1,
            'id_transaksi' => 1,
            'id_paket' => 6,
            'qty' => 7,
            'harga' => 6000,
            'keterangan' => '{"customer_notes":"20 pcs"}',
            'batal' => 0,
            'batal_at' => null,
            'batal_by' => null,
            'alasan_batal' => null,
        ]);
    }
}
