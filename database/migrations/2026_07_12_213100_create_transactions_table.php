<?php

use App\Enums\PaymentStatus;
use App\Enums\TransactionStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('legacy_id')->nullable()->unique();
            $table->string('invoice_code', 30)->unique();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('payment_method_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 30)->default(TransactionStatus::Baru->value)->index();
            $table->string('payment_status', 30)->default(PaymentStatus::BelumDibayar->value)->index();
            $table->dateTime('received_at')->index();
            $table->dateTime('deadline_at')->nullable()->index();
            $table->dateTime('completed_at')->nullable()->index();
            $table->dateTime('paid_at')->nullable()->index();
            $table->dateTime('picked_up_at')->nullable()->index();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('cancelled_at')->nullable()->index();
            $table->string('cancel_reason')->nullable();
            $table->dateTime('points_awarded_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'payment_status'], 'trx_status_payment_idx');
            $table->index(['received_at', 'status'], 'trx_received_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
