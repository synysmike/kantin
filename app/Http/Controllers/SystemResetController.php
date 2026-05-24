<?php

namespace App\Http\Controllers;

use App\Models\FinanceEntry;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\SaleTransaction;
use App\Models\Student;
use App\Models\TopupTransaction;
use App\Models\User;
use App\Support\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class SystemResetController extends Controller
{
    private const CONFIRM_PHRASE = 'RESET';

    public function preview(): JsonResponse
    {
        $this->requireAdmin();

        return response()->json([
            'ok' => true,
            'data' => $this->counts(),
        ]);
    }

    public function execute(Request $request): JsonResponse
    {
        $admin = $this->requireAdmin();

        $v = $request->validate([
            'confirmPhrase' => ['required', 'string'],
            'resetTopup' => ['boolean'],
            'resetPos' => ['boolean'],
            'resetProducts' => ['boolean'],
            'resetCategories' => ['boolean'],
            'resetFinance' => ['boolean'],
        ]);

        if (trim($v['confirmPhrase']) !== self::CONFIRM_PHRASE) {
            throw ValidationException::withMessages([
                'confirmPhrase' => ['Ketik RESET (huruf besar) untuk mengonfirmasi.'],
            ]);
        }

        $flags = [
            'topup' => (bool) ($v['resetTopup'] ?? false),
            'pos' => (bool) ($v['resetPos'] ?? false),
            'products' => (bool) ($v['resetProducts'] ?? false),
            'categories' => (bool) ($v['resetCategories'] ?? false),
            'finance' => (bool) ($v['resetFinance'] ?? false),
        ];

        if (! in_array(true, $flags, true)) {
            throw ValidationException::withMessages([
                'options' => ['Pilih minimal satu area data yang akan dikosongkan.'],
            ]);
        }

        if ($flags['categories'] && ! $flags['products']) {
            throw ValidationException::withMessages([
                'resetCategories' => ['Kosongkan produk juga jika ingin menghapus kategori.'],
            ]);
        }

        $before = $this->counts();

        try {
            $result = DB::transaction(function () use ($flags) {
                $done = [
                    'saleTransactions' => 0,
                    'topupTransactions' => 0,
                    'products' => 0,
                    'categories' => 0,
                    'financeEntries' => 0,
                    'financeFilesRemoved' => 0,
                    'studentsSaldoZeroed' => 0,
                ];

                if ($flags['pos']) {
                    $done['saleTransactions'] = SaleTransaction::query()->count();
                    SaleTransaction::query()->delete();
                }

                if ($flags['topup']) {
                    $done['topupTransactions'] = TopupTransaction::query()->count();
                    TopupTransaction::query()->delete();
                    $done['studentsSaldoZeroed'] = Student::query()->update(['saldo' => 0]);
                }

                if ($flags['products']) {
                    $done['products'] = Product::query()->count();
                    Product::query()->delete();
                }

                if ($flags['finance']) {
                    $entries = FinanceEntry::query()->get();
                    $done['financeEntries'] = $entries->count();
                    foreach ($entries as $entry) {
                        if ($entry->bukti_path && Storage::disk('local')->exists($entry->bukti_path)) {
                            Storage::disk('local')->delete($entry->bukti_path);
                            $done['financeFilesRemoved']++;
                        }
                    }
                    FinanceEntry::query()->delete();
                }

                if ($flags['categories']) {
                    $done['categories'] = ProductCategory::query()->count();
                    ProductCategory::query()->delete();
                }

                return $done;
            });
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Reset gagal: '.$e->getMessage(),
            ], 500);
        }

        ActivityLogger::warning(
            'system.reset',
            'Reset data sistem oleh '.$admin->username,
            ['before' => $before, 'deleted' => $result, 'flags' => $flags],
            $request
        );

        return response()->json([
            'ok' => true,
            'message' => 'Reset data selesai.',
            'data' => [
                'deleted' => $result,
                'remaining' => $this->counts(),
            ],
        ]);
    }

    /**
     * @return array<string, int>
     */
    private function counts(): array
    {
        return [
            'saleTransactions' => SaleTransaction::query()->count(),
            'topupTransactions' => TopupTransaction::query()->count(),
            'products' => Product::query()->count(),
            'categories' => ProductCategory::query()->count(),
            'financeEntries' => FinanceEntry::query()->count(),
            'studentsWithSaldo' => Student::query()->where('saldo', '>', 0)->count(),
            'studentsTotal' => Student::query()->count(),
        ];
    }

    private function requireAdmin(): User
    {
        $user = Auth::user();
        if (! $user instanceof User || ! $user->hasRole('admin')) {
            abort(response()->json([
                'ok' => false,
                'message' => 'Hanya admin yang dapat mengakses reset sistem.',
            ], 403));
        }

        return $user;
    }
}
