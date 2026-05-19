<?php

namespace App\Http\Controllers;

use App\Models\FinanceEntry;
use App\Models\SaleTransaction;
use App\Models\Student;
use App\Models\TopupTransaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Throwable;

class BookkeepingController extends Controller
{
    public function years(): JsonResponse
    {
        try {
            $user = $this->requirePembukuanReader();

            if ($user->hasRole('wali')) {
                $years = SaleTransaction::query()
                    ->selectRaw('YEAR(occurred_at) as y')
                    ->distinct()
                    ->pluck('y')
                    ->filter()
                    ->push((int) now()->format('Y'))
                    ->unique()
                    ->sortDesc()
                    ->values()
                    ->map(fn ($y) => (int) $y)
                    ->all();
            } else {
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

                $financeYears = FinanceEntry::query()
                    ->selectRaw('YEAR(tanggal_transaksi) as y')
                    ->distinct()
                    ->pluck('y')
                    ->filter();

                $years = $saleYears
                    ->merge($topupYears)
                    ->merge($financeYears)
                    ->push((int) now()->format('Y'))
                    ->unique()
                    ->sortDesc()
                    ->values()
                    ->map(fn ($y) => (int) $y)
                    ->all();
            }

            return response()->json([
                'ok' => true,
                'data' => [
                    'years' => $years,
                ],
            ]);
        } catch (HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'ok' => false,
                'message' => 'Gagal memuat daftar tahun.',
            ], 500);
        }
    }

    public function summary(Request $request): JsonResponse
    {
        try {
            $user = $this->requirePembukuanReader();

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
                ->select(['id', 'kode_transaksi', 'occurred_at', 'student_uid', 'student_name', 'nominal', 'items'])
                ->whereBetween('occurred_at', [$start, $end])
                ->orderByDesc('occurred_at')
                ->get();

            $topups = collect();
            if (! $user->hasRole('wali')) {
                $topups = TopupTransaction::query()
                    ->select(['id', 'kode_transaksi', 'tanggal_transaksi', 'student_uid', 'student_name', 'nominal', 'channel_pembayaran', 'kode_referensi'])
                    ->where('status', TopupTransaction::STATUS_SETUJUI)
                    ->whereYear('tanggal_transaksi', $year)
                    ->orderByDesc('tanggal_transaksi')
                    ->orderByDesc('id')
                    ->get();
            }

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
                    'id' => $tx->id,
                    'kodeTransaksi' => $tx->kode_transaksi ?? '',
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
                    'id' => $tu->id,
                    'kodeTransaksi' => $tu->kode_transaksi ?? '',
                    'tanggal' => $tanggal->toIso8601String(),
                    'uid' => $tu->student_uid,
                    'namaSiswa' => $tu->student_name ?? '',
                    'omzet' => $omzet,
                    'modal' => $modal,
                    'laba' => $laba,
                    'keterangan' => 'Top up saldo'.($tu->channel_pembayaran ? ' · '.$tu->channel_pembayaran : '').($tu->kode_referensi ? ' · '.$tu->kode_referensi : ''),
                ];
            });

            $uidsTahun = $sales->pluck('student_uid')
                ->merge($topups->pluck('student_uid'))
                ->filter(fn ($u) => is_string($u) && $u !== '')
                ->unique()
                ->values()
                ->all();

            $saldoSekarangByUid = $uidsTahun === []
                ? []
                : Student::query()->whereIn('uid', $uidsTahun)->pluck('saldo', 'uid')->map(fn ($v) => (int) $v)->all();

            $topupSumByUid = $uidsTahun === []
                ? []
                : TopupTransaction::query()
                    ->where('status', TopupTransaction::STATUS_SETUJUI)
                    ->whereYear('tanggal_transaksi', $year)
                    ->whereIn('student_uid', $uidsTahun)
                    ->groupBy('student_uid')
                    ->selectRaw('student_uid, SUM(nominal) as total_nominal')
                    ->pluck('total_nominal', 'student_uid')
                    ->map(fn ($v) => (int) $v)
                    ->all();

            $saleSumByUid = $uidsTahun === []
                ? []
                : SaleTransaction::query()
                    ->whereBetween('occurred_at', [$start, $end])
                    ->whereIn('student_uid', $uidsTahun)
                    ->groupBy('student_uid')
                    ->selectRaw('student_uid, SUM(nominal) as total_nominal')
                    ->pluck('total_nominal', 'student_uid')
                    ->map(fn ($v) => (int) $v)
                    ->all();

            $saldoAwalTahun = [];
            foreach ($uidsTahun as $uid) {
                $sekarang = (int) ($saldoSekarangByUid[$uid] ?? 0);
                $t = (int) ($topupSumByUid[$uid] ?? 0);
                $p = (int) ($saleSumByUid[$uid] ?? 0);
                $saldoAwalTahun[$uid] = $sekarang - $t + $p;
            }

            $events = [];
            foreach ($sales as $tx) {
                $uid = (string) ($tx->student_uid ?? '');
                if ($uid === '') {
                    continue;
                }
                $events[] = [
                    'jenis' => 'pos',
                    'id' => $tx->id,
                    'uid' => $uid,
                    'delta' => -((int) $tx->nominal),
                    'ts' => $tx->occurred_at->copy(),
                ];
            }
            foreach ($topups as $tu) {
                $uid = (string) $tu->student_uid;
                if ($uid === '') {
                    continue;
                }
                $events[] = [
                    'jenis' => 'topup',
                    'id' => $tu->id,
                    'uid' => $uid,
                    'delta' => (int) $tu->nominal,
                    'ts' => Carbon::parse($tu->tanggal_transaksi)->setTime(12, 0, 0),
                ];
            }

            usort($events, function (array $a, array $b): int {
                $cmp = $a['ts']->timestamp <=> $b['ts']->timestamp;
                if ($cmp !== 0) {
                    return $cmp;
                }
                $order = ['topup' => 0, 'pos' => 1];

                return ($order[$a['jenis']] ?? 99) <=> ($order[$b['jenis']] ?? 99)
                    ?: $a['id'] <=> $b['id'];
            });

            $running = $saldoAwalTahun;
            $saldoSetelah = ['pos' => [], 'topup' => []];
            foreach ($events as $ev) {
                $uid = $ev['uid'];
                $running[$uid] = ($running[$uid] ?? 0) + $ev['delta'];
                $saldoSetelah[$ev['jenis']][$ev['id']] = $running[$uid];
            }

            $attachSaldo = function (array $row) use ($saldoSetelah): array {
                $uid = $row['uid'] ?? '';
                if (! is_string($uid) || $uid === '') {
                    $row['akumulasiSaldoSiswa'] = null;

                    return $row;
                }
                $jenis = $row['jenis'] === 'topup' ? 'topup' : 'pos';
                $id = (int) ($row['id'] ?? 0);
                $row['akumulasiSaldoSiswa'] = $saldoSetelah[$jenis][$id] ?? null;

                return $row;
            };

            $rincian = $rincianSales->map($attachSaldo)
                ->concat($rincianTopup->map($attachSaldo))
                ->sortByDesc(fn (array $row) => strtotime($row['tanggal']))
                ->values()
                ->map(function (array $row) {
                    unset($row['id']);

                    return $row;
                })
                ->all();

            $totalTransaksi = $sales->count() + $topups->count();

            $posModalTotal = $sales->sum(fn (SaleTransaction $tx) => $this->sumModalFromItems($tx->items ?? []));
            $posOmzetTotal = (int) $sales->sum('nominal');
            $totalLabaPos = $posOmzetTotal - $posModalTotal;

            $totalAkumulasiSaldoSiswa = $user->hasRole('wali')
                ? (is_string($user->student_uid) && $user->student_uid !== ''
                    ? (int) (Student::query()->where('uid', $user->student_uid)->value('saldo') ?? 0)
                    : 0)
                : (int) Student::query()->sum('saldo');

            $danaMasuk = [];
            if ($user->hasRole('admin')) {
                $danaMasuk = FinanceEntry::query()
                    ->whereYear('tanggal_transaksi', $year)
                    ->withCount('products')
                    ->orderByDesc('tanggal_transaksi')
                    ->orderByDesc('id')
                    ->get()
                    ->map(static function (FinanceEntry $f) {
                        return [
                            'id' => $f->id,
                            'kodeReferensi' => $f->kode_referensi,
                            'nominal' => (int) $f->nominal,
                            'sumberDana' => $f->sumber_dana,
                            'tanggal' => $f->tanggal_transaksi->copy()->startOfDay()->toIso8601String(),
                            'verifiedAt' => $f->verified_at?->toIso8601String(),
                            'produkTerkait' => (int) ($f->products_count ?? 0),
                            'hasBukti' => (bool) $f->bukti_path,
                        ];
                    })
                    ->all();
            }

            return response()->json([
                'ok' => true,
                'data' => [
                    'year' => $year,
                    'totalTransaksi' => $totalTransaksi,
                    'totalOmzet' => $totalOmzet,
                    'totalModal' => $totalModal,
                    'totalLaba' => $totalLabaPos,
                    'totalAkumulasiSaldoSiswa' => $totalAkumulasiSaldoSiswa,
                    'rincian' => $rincian,
                    'ringkasanPos' => [
                        'transaksi' => $sales->count(),
                        'omzet' => $posOmzetTotal,
                        'modal' => $posModalTotal,
                        'laba' => $totalLabaPos,
                    ],
                    'danaMasuk' => $danaMasuk,
                ],
            ]);
        } catch (HttpResponseException $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'ok' => false,
                'message' => 'Gagal memuat ringkasan pembukuan. Coba tahun lain atau hubungi admin jika berulang.',
            ], 500);
        }
    }

    private function requirePembukuanReader(): User
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            throw new HttpResponseException(response()->json([
                'ok' => false,
                'message' => 'Silakan login ulang.',
            ], 401));
        }
        if (! $user->hasAnyRole(['admin', 'wali'])) {
            throw new HttpResponseException(response()->json([
                'ok' => false,
                'message' => 'Akses ditolak.',
            ], 403));
        }

        return $user;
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
            $qty = max(1, (int) ($item['qty'] ?? 1));
            $sum += (int) ($item['hargaBeli'] ?? 0) * $qty;
        }

        return $sum;
    }
}
