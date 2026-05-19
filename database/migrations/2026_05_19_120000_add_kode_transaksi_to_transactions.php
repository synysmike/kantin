<?php

use App\Support\TransactionCodeGenerator;
use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sale_transactions', function (Blueprint $table) {
            $table->string('kode_transaksi', 32)->nullable()->after('id');
        });

        Schema::table('topup_transactions', function (Blueprint $table) {
            $table->string('kode_transaksi', 32)->nullable()->after('id');
        });

        TransactionCodeGenerator::backfillTable(
            TransactionCodeGenerator::PREFIX_POS,
            'sale_transactions',
            function ($row) {
                $raw = $row->occurred_at ?? $row->created_at;

                return Carbon::parse($raw);
            }
        );

        TransactionCodeGenerator::backfillTable(
            TransactionCodeGenerator::PREFIX_TOPUP,
            'topup_transactions',
            function ($row) {
                $tanggal = Carbon::parse($row->tanggal_transaksi)->startOfDay();
                $created = Carbon::parse($row->created_at);

                return $tanggal->setTimeFromTimeString($created->format('H:i:s'));
            }
        );

        Schema::table('sale_transactions', function (Blueprint $table) {
            $table->unique('kode_transaksi');
        });

        Schema::table('topup_transactions', function (Blueprint $table) {
            $table->unique('kode_transaksi');
        });
    }

    public function down(): void
    {
        Schema::table('sale_transactions', function (Blueprint $table) {
            $table->dropUnique(['kode_transaksi']);
            $table->dropColumn('kode_transaksi');
        });

        Schema::table('topup_transactions', function (Blueprint $table) {
            $table->dropUnique(['kode_transaksi']);
            $table->dropColumn('kode_transaksi');
        });
    }
};
