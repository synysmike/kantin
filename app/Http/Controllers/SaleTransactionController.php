<?php

namespace App\Http\Controllers;

use App\Models\SaleTransaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SaleTransactionController extends Controller
{
    /**
     * Mencatat transaksi penjualan (POS) ke database untuk pembukuan & laporan.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'uid' => ['nullable', 'string', 'max:255'],
            'namaSiswa' => ['nullable', 'string', 'max:255'],
            'nominal' => ['required', 'integer', 'min:1'],
            'tanggal' => ['nullable', 'date'],
            'items' => ['nullable', 'array'],
            'items.*.productId' => ['nullable', 'string', 'max:255'],
            'items.*.nama' => ['nullable', 'string', 'max:255'],
            'items.*.harga' => ['nullable', 'integer', 'min:0'],
            'items.*.hargaBeli' => ['nullable', 'integer', 'min:0'],
        ]);

        SaleTransaction::query()->create([
            'student_uid' => $validated['uid'] ?? null,
            'student_name' => $validated['namaSiswa'] ?? null,
            'nominal' => $validated['nominal'],
            'occurred_at' => isset($validated['tanggal'])
                ? \Carbon\Carbon::parse($validated['tanggal'])
                : now(),
            'items' => $validated['items'] ?? [],
        ]);

        return response()->json([
            'ok' => true,
            'message' => 'Transaksi tercatat.',
        ]);
    }
}
