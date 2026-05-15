<?php

namespace App\Http\Controllers;

use App\Models\SaleTransaction;
use App\Models\TopupTransaction;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BookkeepingController extends Controller
{
    public function years(): JsonResponse
    {
        $saleYears = SaleTransaction::query()
            ->selectRaw('YEAR(occurred_at) as y')
            ->distinct()
            ->pluck('y')
            ->filter();

        $topupYears = TopupTransaction::query()
            ->selectRaw('YEAR(tanggal_transaksi) as y')
            ->distinct()
            ->pluck('y')
            ->filter();

        $years = $saleYears
            ->merge($topupYears)
            ->push((int) now()->format('Y'))
            ->unique()
            ->sortDesc()
            ->values()
            ->map(fn ($y) => (int) $y)
            ->all();

        return response()->json([
            'ok' => true,
            'data' => [
                'years' => $years,
            ],
        ]);
    }

    public function summary(Request $request): JsonResponse
    {
        $year = (int) $request->query('year', now()->format('Y'));
        if ($year < 2000 || $year > 2100) {
            return response()->json([
                'ok' => false,
                'message' => 'Parameter tahun tidak valid.',
            ], 422);
        }

        $start = sprintf('%d-01-01 00:00:00', $year);
        $end = sprintf('%d-12-31 23:59:59', $year);

        $sales = SaleTransaction::query()
            ->whereBetween('occurred_at', [$start, $end])
            ->orderByDesc('occurred_at')
            ->get();

        $topups = TopupTransaction::query()
            ->where('status', TopupTransaction::STATUS_SETUJUI)
            ->whereYear('tanggal_transaksi', $year)
            ->orderByDesc('tanggal_transaksi')
            ->orderByDesc('id')
            ->get();

        $totalOmzet = 0;
        $totalModal = 0;

        $rincianSales = $sales->map(function (SaleTransaction $tx) use (&$totalOmzet, &$totalModal) {
            $omzet = (int) $tx->nominal;
            $modal = $this->sumModalFromItems($tx->items ?? []);
            $laba = $omzet - $modal;
            $totalOmzet += $omzet;
            $totalModal += $modal;

            return [
                'jenis' => 'pos',
                'tanggal' => $tx->occurred_at->toIso8601String(),
                'uid' => $tx->student_uid ?? '',
                'namaSiswa' => $tx->student_name ?? '',
                'omzet' => $omzet,
                'modal' => $modal,
                'laba' => $laba,
            ];
        });

        $rincianTopup = $topups->map(function (TopupTransaction $tu) use (&$totalOmzet, &$totalModal) {
            $omzet = (int) $tu->nominal;
            $modal = 0;
            $laba = $omzet;
            $totalOmzet += $omzet;
            $totalModal += $modal;

            $tanggal = Carbon::parse($tu->tanggal_transaksi)->setTime(12, 0, 0);

            return [
                'jenis' => 'topup',
                'tanggal' => $tanggal->toIso8601String(),
                'uid' => $tu->student_uid,
                'namaSiswa' => $tu->student_name ?? '',
                'omzet' => $omzet,
                'modal' => $modal,
                'laba' => $laba,
                'keterangan' => 'Top up saldo' . ($tu->channel_pembayaran ? ' · ' . $tu->channel_pembayaran : '') . ($tu->kode_referensi ? ' · ' . $tu->kode_referensi : ''),
            ];
        });

        $rincian = $rincianSales->concat($rincianTopup)
            ->sortByDesc(fn (array $row) => strtotime($row['tanggal']))
            ->values()
            ->all();

        $totalTransaksi = $sales->count() + $topups->count();

        return response()->json([
            'ok' => true,
            'data' => [
                'year' => $year,
                'totalTransaksi' => $totalTransaksi,
                'totalOmzet' => $totalOmzet,
                'totalModal' => $totalModal,
                'totalLaba' => $totalOmzet - $totalModal,
                'rincian' => $rincian,
            ],
        ]);
    }

    /**
     * @param  array<int, mixed>|null  $items
     */
    private function sumModalFromItems(?array $items): int
    {
        if (! is_array($items)) {
            return 0;
        }

        $sum = 0;
        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }
            $sum += (int) ($item['hargaBeli'] ?? 0);
        }

        return $sum;
    }
}
