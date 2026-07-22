<?php

/**
 * RBAC kantin: cluster izin (grup logis) + pemetaan ke peran Spatie.
 * Nama izin dipakai di middleware route `permission:nama.izin`.
 */
return [
    'clusters' => [
        'kartu_siswa' => [
            'students.read',
            'students.manage',
            'students.biodata',
        ],
        'pengguna_internal' => [
            'users.manage',
        ],
        'master_produk' => [
            'categories.manage',
            'products.manage',
        ],
        'pos_penjualan' => [
            'pos.checkout',
            'sales.read',
        ],
        'saldo_topup' => [
            'topup.read',
            'topup.create',
            'topup.manage',
            'topup.verify',
            'topup.dump',
        ],
        'laporan' => [
            'pembukuan.read',
        ],
        'keuangan' => [
            'finance.read',
            'finance.manage',
            'finance.verify',
        ],
        'sistem' => [
            'logs.read',
            'logs.clear',
            'system.reset.read',
            'system.reset.execute',
            'branding.manage',
        ],
    ],

    /**
     * Peran aplikasi (Spatie Role). Admin memakai '*' = semua izin di atas.
     */
    'roles' => [
        'admin' => '*',
        'kasir' => [
            'students.read',
            'categories.manage',
            'products.manage',
            'pos.checkout',
            'sales.read',
            'topup.read',
            'topup.create',
            'topup.manage',
            'finance.read',
        ],
        'wali' => [
            'students.read',
            'students.biodata',
            'sales.read',
            'topup.read',
            'topup.create',
            'topup.manage',
        ],
    ],
];
