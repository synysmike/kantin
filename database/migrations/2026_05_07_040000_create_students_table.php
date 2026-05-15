<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('uid')->unique();
            $table->string('nama');
            $table->unsignedBigInteger('saldo')->default(0);
            $table->string('kelas')->nullable();
            $table->date('tanggal_lahir')->nullable();
            $table->text('alamat_rumah')->nullable();
            $table->string('no_induk')->nullable();
            $table->string('jenis_kelamin', 1)->nullable();
            $table->string('nama_wali')->nullable();
            $table->string('no_hp_wali')->nullable();
            $table->string('status_kartu')->default('Aktif');
            $table->unsignedBigInteger('limit_harian')->default(0);
            $table->string('alergi_makanan')->nullable();
            $table->text('catatan_khusus')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
