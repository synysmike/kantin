<?php

namespace App\Support;

use App\Models\FinanceEntry;
use App\Models\Product;
use App\Models\SaleTransaction;

/**
 * Hitung pemakaian dana keuangan untuk stok produk (harga beli × qty modal).
 * Qty modal = stok saat ini + qty terjual POS (agar tidak berubah saat barang terjual).
 */
class FinanceFundUsage
{
    /**
     * @param  list<string>  $productIds
     * @return array<string, int>
     */
    public static function qtySoldMapForProducts(array $productIds): array
    {
        if ($productIds === []) {
            return [];
        }

        $map = array_fill_keys($productIds, 0);

        SaleTransaction::query()
            ->select(['items'])
            ->orderBy('id')
            ->chunk(200, function ($sales) use (&$map) {
                foreach ($sales as $sale) {
                    if (! is_array($sale->items)) {
                        continue;
                    }
                    foreach ($sale->items as $item) {
                        $productId = (string) ($item['productId'] ?? '');
                        if ($productId !== '' && array_key_exists($productId, $map)) {
                            $map[$productId] += max(0, (int) ($item['qty'] ?? 0));
                        }
                    }
                }
            });

        return $map;
    }

    public static function qtyModal(Product $product, ?int $qtyTerjual = null): int
    {
        $stok = (int) $product->stok;
        if ($qtyTerjual === null) {
            $map = static::qtySoldMapForProducts([$product->id]);
            $qtyTerjual = (int) ($map[$product->id] ?? 0);
        }

        return max(0, $stok + max(0, $qtyTerjual));
    }

    public static function amountForProduct(Product $product, ?int $qtyTerjual = null): int
    {
        return (int) $product->harga_beli * static::qtyModal($product, $qtyTerjual);
    }

    /**
     * Total dana terpakai pada satu entri keuangan.
     *
     * @param  string|null  $exceptProductId  Abaikan produk ini (saat update).
     */
    public static function usedForFinanceEntry(int $financeEntryId, ?string $exceptProductId = null): int
    {
        $products = Product::query()
            ->where('finance_entry_id', $financeEntryId)
            ->when($exceptProductId, fn ($q) => $q->where('id', '!=', $exceptProductId))
            ->get(['id', 'harga_beli', 'stok']);

        if ($products->isEmpty()) {
            return 0;
        }

        $soldMap = static::qtySoldMapForProducts($products->pluck('id')->all());
        $total = 0;
        foreach ($products as $product) {
            $total += static::amountForProduct($product, (int) ($soldMap[$product->id] ?? 0));
        }

        return $total;
    }

    public static function remainingForFinanceEntry(FinanceEntry $entry, ?string $exceptProductId = null): int
    {
        return (int) $entry->nominal - static::usedForFinanceEntry((int) $entry->id, $exceptProductId);
    }

    /**
     * Pastikan sisa dana cukup untuk pembelian stok baru.
     *
     * @throws \RuntimeException
     */
    public static function assertEnoughBalance(
        FinanceEntry $entry,
        int $hargaBeli,
        int $stok,
        ?string $exceptProductId = null
    ): void {
        $need = $hargaBeli * $stok;
        if ($need <= 0) {
            return;
        }

        $sisa = static::remainingForFinanceEntry($entry, $exceptProductId);
        if ($need > $sisa) {
            throw new \RuntimeException(
                'Sisa saldo sumber dana tidak cukup. Dibutuhkan Rp'.
                number_format($need, 0, ',', '.').
                ', sisa Rp'.
                number_format(max(0, $sisa), 0, ',', '.').
                ' ('.$entry->kode_referensi.' · '.$entry->sumber_dana.').'
            );
        }
    }
}
