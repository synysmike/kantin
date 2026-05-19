<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class TransactionCodeGenerator
{
    public const PREFIX_POS = 'POS';

    public const PREFIX_TOPUP = 'TOP';

    /**
     * Format: {PREFIX}-{SEQ5}-{YYYYMMDD}-{HHmmss}
     * SEQ = nomor urut harian per jenis transaksi (mulai 00001).
     */
    public static function next(string $prefix, string $table, Carbon $at): string
    {
        $date = $at->format('Ymd');
        $time = $at->format('His');

        $count = DB::table($table)
            ->where('kode_transaksi', 'like', $prefix.'-%-'.$date.'-%')
            ->lockForUpdate()
            ->count();

        $seq = $count + 1;
        $code = self::format($prefix, $seq, $at);

        while (DB::table($table)->where('kode_transaksi', $code)->exists()) {
            $seq++;
            $code = self::format($prefix, $seq, $at);
        }

        return $code;
    }

    public static function format(string $prefix, int $seq, Carbon $at): string
    {
        return sprintf(
            '%s-%s-%s-%s',
            $prefix,
            str_pad((string) $seq, 5, '0', STR_PAD_LEFT),
            $at->format('Ymd'),
            $at->format('His')
        );
    }

    /**
     * Isi kode untuk data lama (urut per id, nomor urut per hari).
     */
    public static function backfillTable(string $prefix, string $table, callable $resolveAt): int
    {
        $seqByDay = [];
        $updated = 0;

        DB::table($table)
            ->orderBy('id')
            ->lazyById()
            ->each(function ($row) use ($prefix, $table, $resolveAt, &$seqByDay, &$updated) {
                if (! empty($row->kode_transaksi)) {
                    return;
                }

                $at = $resolveAt($row);
                $dayKey = $at->format('Ymd');
                $seqByDay[$dayKey] = ($seqByDay[$dayKey] ?? 0) + 1;
                $code = self::format($prefix, $seqByDay[$dayKey], $at);

                DB::table($table)->where('id', $row->id)->update(['kode_transaksi' => $code]);
                $updated++;
            });

        return $updated;
    }
}
