<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sale_transactions', function (Blueprint $table) {
            $table->index('occurred_at', 'sale_transactions_occurred_at_index');
        });

        Schema::table('topup_transactions', function (Blueprint $table) {
            $table->index(['status', 'tanggal_transaksi'], 'topup_status_tanggal_index');
        });
    }

    public function down(): void
    {
        Schema::table('sale_transactions', function (Blueprint $table) {
            $table->dropIndex('sale_transactions_occurred_at_index');
        });

        Schema::table('topup_transactions', function (Blueprint $table) {
            $table->dropIndex('topup_status_tanggal_index');
        });
    }
};
