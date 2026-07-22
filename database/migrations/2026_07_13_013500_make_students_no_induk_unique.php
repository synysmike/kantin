<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Backfill no_induk kosong agar bisa unique (pakai uid sebagai nilai sementara).
        $empty = DB::table('students')
            ->where(function ($q) {
                $q->whereNull('no_induk')->orWhere('no_induk', '');
            })
            ->orderBy('id')
            ->get();

        foreach ($empty as $row) {
            DB::table('students')->where('id', $row->id)->update([
                'no_induk' => 'NIS-'.$row->uid,
            ]);
        }

        // Dedup jika ada no_induk ganda: tambahkan suffix id.
        $dupes = DB::table('students')
            ->select('no_induk', DB::raw('COUNT(*) as c'))
            ->whereNotNull('no_induk')
            ->where('no_induk', '!=', '')
            ->groupBy('no_induk')
            ->having('c', '>', 1)
            ->pluck('no_induk');

        foreach ($dupes as $nis) {
            $rows = DB::table('students')->where('no_induk', $nis)->orderBy('id')->get();
            foreach ($rows as $i => $row) {
                if ($i === 0) {
                    continue;
                }
                DB::table('students')->where('id', $row->id)->update([
                    'no_induk' => $nis.'-'.$row->id,
                ]);
            }
        }

        Schema::table('students', function (Blueprint $table) {
            $table->unique('no_induk');
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropUnique(['no_induk']);
        });
    }
};
