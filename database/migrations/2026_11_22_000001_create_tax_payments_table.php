<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tax_payments', function (Blueprint $table) {
            $table->id();
            $table->string('tax_type', 30); // PPN, 50304, 50305, 50306, 20302, 20303, 20304
            $table->string('tax_account_code', 20)->nullable();
            $table->string('tax_label', 150);
            $table->unsignedSmallInteger('tax_period_year');
            $table->unsignedTinyInteger('tax_period_month');
            $table->date('payment_date');
            $table->unsignedBigInteger('cast_account_id')->nullable();
            $table->string('ntpn', 50)->nullable();
            $table->decimal('ppn_keluaran', 18, 2)->default(0);
            $table->decimal('ppn_masukan', 18, 2)->default(0);
            $table->decimal('ppn_masukan_credited', 18, 2)->default(0);
            $table->string('ppn_status', 20)->nullable(); // KURANG_BAYAR, LEBIH_BAYAR, NIHIL
            $table->decimal('nominal_paid', 18, 2)->default(0);
            $table->string('status', 20)->default('POSTED');
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['tax_type', 'tax_period_year', 'tax_period_month'], 'tax_payments_type_period_idx');
            $table->index('payment_date', 'tax_payments_payment_date_idx');
            $table->index('cast_account_id', 'tax_payments_cast_account_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_payments');
    }
};
