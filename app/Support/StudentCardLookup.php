<?php

namespace App\Support;

use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;

/**
 * Resolusi identitas kartu siswa: QR kode = NIS (no_induk).
 * Fallback ke uid untuk data/legacy lama.
 */
class StudentCardLookup
{
    public static function normalize(string $code): string
    {
        return trim($code);
    }

    /**
     * Cari siswa dari kode kartu (NIS / QR). Fallback uid.
     */
    public static function find(string $code, bool $lockForUpdate = false): ?Student
    {
        $code = static::normalize($code);
        if ($code === '') {
            return null;
        }

        $byNis = static::baseQuery($lockForUpdate)->where('no_induk', $code)->first();
        if ($byNis) {
            return $byNis;
        }

        return static::baseQuery($lockForUpdate)->where('uid', $code)->first();
    }

    public static function findOrFailMessage(string $code, bool $lockForUpdate = false): Student
    {
        $student = static::find($code, $lockForUpdate);
        if (! $student) {
            throw new \RuntimeException('NIS / kartu tidak dikenal.');
        }

        return $student;
    }

    private static function baseQuery(bool $lockForUpdate): Builder
    {
        $q = Student::query();
        if ($lockForUpdate) {
            $q->lockForUpdate();
        }

        return $q;
    }
}
