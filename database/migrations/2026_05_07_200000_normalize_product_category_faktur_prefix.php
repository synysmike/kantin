<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('product_categories')->cursor() as $row) {
            $norm = $this->normalizeToThreeCharPrefix((string) $row->format_kode_faktur);
            DB::table('product_categories')->where('id', $row->id)->update([
                'format_kode_faktur' => $norm,
                'updated_at' => now(),
            ]);
        }
    }

    private function normalizeToThreeCharPrefix(string $raw): string
    {
        $t = trim($raw);
        if ($t !== '' && str_contains($t, '{')) {
            $t = explode('{', $t, 2)[0];
        }
        $clean = strtoupper(preg_replace('/[^A-Z0-9]/', '', $t) ?? '');
        $clean = substr($clean, 0, 3);

        return str_pad($clean, 3, 'X');
    }

    public function down(): void
    {
        // Template lama tidak dapat dipulihkan otomatis.
    }
};
