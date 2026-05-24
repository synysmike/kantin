<?php

namespace App\Support;

use App\Models\SaleTransaction;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Support\Facades\Config;

/**
 * Limit harian kartu siswa: berlaku per hari kalender (bukan akumulasi permanen).
 * Belanja hari ini dijumlah dari transaksi POS pada tanggal yang sama; berganti hari limit penuh kembali.
 */
class StudentDailyLimit
{
    public static function timezone(): string
    {
        return (string) Config::get('app.timezone', 'UTC');
    }

    public static function today(): Carbon
    {
        return Carbon::now(static::timezone());
    }

    public static function todayDateString(): string
    {
        return static::today()->toDateString();
    }

    /** Total nominal belanja POS siswa pada hari kalender berjalan. */
    public static function sumBelanjaHariIni(string $studentUid, ?string $dateYmd = null): int
    {
        $date = $dateYmd ?? static::todayDateString();

        return (int) SaleTransaction::query()
            ->where('student_uid', $studentUid)
            ->whereDate('occurred_at', $date)
            ->sum('nominal');
    }

    /**
     * Sisa limit hari ini; null jika kartu tanpa limit harian (0).
     */
    public static function sisaLimitHariIni(Student $student, ?int $belanjaHariIni = null): ?int
    {
        $limit = (int) ($student->limit_harian ?? 0);
        if ($limit <= 0) {
            return null;
        }

        $spent = $belanjaHariIni ?? static::sumBelanjaHariIni($student->uid);

        return max(0, $limit - $spent);
    }

    /**
     * @throws \RuntimeException jika total belanja baru melebihi sisa limit hari ini
     */
    public static function assertCheckoutWithinLimit(Student $student, int $cartTotal): void
    {
        $limitHarian = (int) ($student->limit_harian ?? 0);
        if ($limitHarian <= 0) {
            return;
        }

        $belanjaHariIni = static::sumBelanjaHariIni($student->uid);
        if ($belanjaHariIni + $cartTotal > $limitHarian) {
            $sisa = max(0, $limitHarian - $belanjaHariIni);
            throw new \RuntimeException(
                'Total belanja melebihi limit harian kartu (limit Rp'.
                number_format($limitHarian, 0, ',', '.').
                ', sudah dipakai hari ini Rp'.
                number_format($belanjaHariIni, 0, ',', '.').
                ', sisa Rp'.
                number_format($sisa, 0, ',', '.').
                '). Limit direset penuh pada hari berikutnya. Kurangi item keranjang.'
            );
        }
    }

    /**
     * @return array{belanjaHariIni: int, sisaLimitHariIni: ?int, tanggalLimit: string}
     */
    public static function limitSnapshot(Student $student): array
    {
        $belanjaHariIni = static::sumBelanjaHariIni($student->uid);

        return [
            'belanjaHariIni' => $belanjaHariIni,
            'sisaLimitHariIni' => static::sisaLimitHariIni($student, $belanjaHariIni),
            'tanggalLimit' => static::todayDateString(),
        ];
    }
}
