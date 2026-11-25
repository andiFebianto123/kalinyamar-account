<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tax_payments', function (Blueprint $table) {
            $table->decimal('ppn_overpayment_added', 18, 2)->default(0)->after('ppn_masukan_credited');
            $table->decimal('ppn_overpayment_used', 18, 2)->default(0)->after('ppn_overpayment_added');
        });
    }

    public function down(): void
    {
        Schema::table('tax_payments', function (Blueprint $table) {
            $table->dropColumn(['ppn_overpayment_added', 'ppn_overpayment_used']);
        });
    }
};
