<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('topup_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('student_uid')->index();
            $table->string('student_name')->nullable();
            $table->unsignedBigInteger('nominal');
            $table->date('tanggal_transaksi');
            $table->string('status', 32)->default('Diproses');
            $table->string('channel_pembayaran', 64)->default('Tunai');
            $table->string('petugas_verifikator')->nullable();
            $table->string('kode_referensi')->nullable();
            $table->json('bukti_transaksi')->nullable();
            $table->text('catatan_keamanan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('topup_transactions');
    }
};
