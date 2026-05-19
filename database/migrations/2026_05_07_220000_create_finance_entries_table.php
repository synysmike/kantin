<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('finance_entries', function (Blueprint $table) {
            $table->id();
            $table->string('kode_referensi', 48)->unique();
            $table->unsignedBigInteger('nominal');
            $table->string('sumber_dana');
            $table->text('keterangan')->nullable();
            $table->date('tanggal_transaksi');
            $table->string('metode_setor', 64)->nullable();
            $table->string('nama_pengirim', 191)->nullable();
            $table->string('no_referensi_bank', 191)->nullable();
            $table->string('bukti_path')->nullable();
            $table->string('bukti_original_name')->nullable();
            $table->string('bukti_mime', 128)->nullable();
            $table->string('bukti_sha256', 64)->nullable();
            $table->string('ip_pencatat', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->text('catatan_keamanan')->nullable();
            $table->foreignId('created_by_user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('verified_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index('tanggal_transaksi');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('finance_entry_id')
                ->nullable()
                ->after('product_category_id')
                ->constrained('finance_entries')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['finance_entry_id']);
            $table->dropColumn('finance_entry_id');
        });

        Schema::dropIfExists('finance_entries');
    }
};
