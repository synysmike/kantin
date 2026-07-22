<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\SystemResetController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\LoginBackgroundController;
use App\Http\Controllers\BookkeepingController;
use App\Http\Controllers\BrandingController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\ProductCategoryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\SaleTransactionController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\TopupTransactionController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('login');
});

Route::get('/auth.js', fn () => response()->file(base_path('auth.js'), ['Content-Type' => 'application/javascript; charset=UTF-8']));
Route::get('/app.js', fn () => response()->file(base_path('app.js'), ['Content-Type' => 'application/javascript; charset=UTF-8']));
Route::get('/header.js', fn () => response()->file(base_path('header.js'), ['Content-Type' => 'application/javascript; charset=UTF-8']));
Route::get('/header.css', fn () => response()->file(base_path('header.css'), ['Content-Type' => 'text/css; charset=UTF-8']));
Route::get('/topup-struk.js', fn () => response()->file(base_path('topup-struk.js'), ['Content-Type' => 'application/javascript; charset=UTF-8']));
Route::get('/pos-struk.js', fn () => response()->file(base_path('pos-struk.js'), ['Content-Type' => 'application/javascript; charset=UTF-8']));

Route::view('/login', 'login');
Route::view('/login-backgrounds', 'login-backgrounds');
Route::view('/index', 'index');
Route::view('/siswa', 'siswa');
Route::view('/users', 'users');
Route::view('/topup', 'topup');
Route::view('/topup-verifikasi', 'topup-verifikasi');
Route::view('/pos', 'pos');
Route::view('/produk', 'produk');
Route::view('/kategori', 'kategori');
Route::view('/pembukuan', 'pembukuan');
Route::view('/keuangan', 'keuangan');
Route::view('/log', 'log');
Route::view('/reset-sistem', 'reset-sistem');
Route::view('/biodata', 'biodata');
Route::view('/riwayat-belanja', 'riwayat-belanja');

Route::redirect('/login.html', '/login');
Route::redirect('/index.html', '/index');
Route::redirect('/siswa.html', '/siswa');
Route::redirect('/users.html', '/users');
Route::redirect('/topup.html', '/topup');
Route::redirect('/topup-verifikasi.html', '/topup-verifikasi');
Route::redirect('/pos.html', '/pos');
Route::redirect('/produk.html', '/produk');
Route::redirect('/kategori.html', '/kategori');
Route::redirect('/pembukuan.html', '/pembukuan');
Route::redirect('/keuangan.html', '/keuangan');
Route::redirect('/log.html', '/log');
Route::redirect('/reset-sistem.html', '/reset-sistem');
Route::redirect('/tahun.html', '/pembukuan');
Route::redirect('/tahun', '/pembukuan');
Route::redirect('/biodata.html', '/biodata');
Route::redirect('/riwayat-belanja.html', '/riwayat-belanja');

Route::post('/api/login', [AuthController::class, 'login'])
    ->withoutMiddleware([VerifyCsrfToken::class]);

Route::get('/favicon.ico', [BrandingController::class, 'favicon'])
    ->withoutMiddleware([VerifyCsrfToken::class]);
Route::get('/apple-touch-icon.png', [BrandingController::class, 'favicon'])
    ->withoutMiddleware([VerifyCsrfToken::class]);

// Logo institusi: harus bisa dipakai di <img src> tanpa header token
Route::get('/api/branding/logo', [BrandingController::class, 'show'])
    ->withoutMiddleware([VerifyCsrfToken::class]);
Route::get('/api/branding', [BrandingController::class, 'meta'])
    ->withoutMiddleware([VerifyCsrfToken::class]);

// Slide background login (publik, untuk slideshow)
Route::get('/api/login-backgrounds', [LoginBackgroundController::class, 'publicIndex'])
    ->withoutMiddleware([VerifyCsrfToken::class]);

Route::middleware(['kantin.auth'])->group(function () {
    Route::post('/api/logout', [AuthController::class, 'logout'])
        ->withoutMiddleware([VerifyCsrfToken::class]);

    Route::get('/api/session', [AuthController::class, 'session'])
        ->withoutMiddleware([VerifyCsrfToken::class]);

    Route::withoutMiddleware([VerifyCsrfToken::class])->group(function () {
        Route::middleware(['permission:students.read'])->group(function () {
            Route::get('/api/students', [StudentController::class, 'index']);
            Route::get('/api/students/by-nis/{nis}', [StudentController::class, 'showByNis']);
            Route::get('/api/students/by-uid/{uid}', [StudentController::class, 'showByUid']);
        });

        Route::middleware(['permission:students.manage'])->group(function () {
            Route::get('/api/students/template', [StudentController::class, 'downloadTemplate']);
            Route::post('/api/students/import', [StudentController::class, 'import']);
            Route::post('/api/students', [StudentController::class, 'store']);
            Route::delete('/api/students/{uid}', [StudentController::class, 'destroy']);
        });

        Route::middleware(['permission:students.manage|students.biodata'])->group(function () {
            Route::put('/api/students/{uid}', [StudentController::class, 'update']);
        });

        Route::middleware(['permission:users.manage'])->group(function () {
            Route::get('/api/manage-users', [UserManagementController::class, 'index']);
            Route::post('/api/manage-users', [UserManagementController::class, 'store']);
            Route::put('/api/manage-users/{user}', [UserManagementController::class, 'update']);
            Route::delete('/api/manage-users/{user}', [UserManagementController::class, 'destroy']);
            Route::get('/api/manage-users/wali/template', [UserManagementController::class, 'downloadWaliTemplate']);
            Route::post('/api/manage-users/wali/import', [UserManagementController::class, 'importWali']);
        });

        Route::middleware(['permission:pembukuan.read'])->group(function () {
            Route::get('/api/pembukuan/years', [BookkeepingController::class, 'years']);
            Route::get('/api/pembukuan/summary', [BookkeepingController::class, 'summary']);
            Route::get('/api/pembukuan/period', [BookkeepingController::class, 'period']);
        });

        Route::middleware(['permission:finance.read'])->group(function () {
            Route::get('/api/finance-entries', [FinanceController::class, 'index']);
            Route::get('/api/finance-entries/{financeEntry}', [FinanceController::class, 'show']);
        });
        Route::middleware(['permission:finance.manage'])->group(function () {
            Route::post('/api/finance-entries', [FinanceController::class, 'store']);
        });
        Route::middleware(['permission:finance.verify'])->group(function () {
            Route::post('/api/finance-entries/{financeEntry}/verify', [FinanceController::class, 'verify']);
            Route::get('/api/finance-entries/{financeEntry}/bukti', [FinanceController::class, 'downloadBukti']);
        });

        Route::middleware(['role_or_permission:admin|kasir|wali|sales.read'])->group(function () {
            Route::get('/api/sale-transactions', [SaleTransactionController::class, 'index']);
            Route::get('/api/sale-transactions/{saleTransaction}', [SaleTransactionController::class, 'show']);
        });
        Route::middleware(['permission:pos.checkout'])->group(function () {
            Route::post('/api/sale-transactions', [SaleTransactionController::class, 'store']);
        });

        Route::middleware(['permission:products.manage'])->group(function () {
            Route::get('/api/products', [ProductController::class, 'index']);
            Route::post('/api/products', [ProductController::class, 'store']);
            Route::put('/api/products/{product}', [ProductController::class, 'update']);
            Route::delete('/api/products/{product}', [ProductController::class, 'destroy']);
        });

        Route::middleware(['permission:categories.manage'])->group(function () {
            Route::get('/api/product-categories', [ProductCategoryController::class, 'index']);
            Route::post('/api/product-categories', [ProductCategoryController::class, 'store']);
            Route::put('/api/product-categories/{productCategory}', [ProductCategoryController::class, 'update']);
            Route::delete('/api/product-categories/{productCategory}', [ProductCategoryController::class, 'destroy']);
        });

        Route::middleware(['permission:topup.read'])->group(function () {
            Route::get('/api/topup-transactions', [TopupTransactionController::class, 'index']);
            Route::get('/api/topup-transactions/{topupTransaction}', [TopupTransactionController::class, 'show']);
        });
        Route::middleware(['permission:topup.create'])->group(function () {
            Route::post('/api/topup-transactions', [TopupTransactionController::class, 'store']);
        });
        Route::middleware(['permission:topup.manage'])->group(function () {
            Route::put('/api/topup-transactions/{topupTransaction}', [TopupTransactionController::class, 'update']);
            Route::delete('/api/topup-transactions/{topupTransaction}', [TopupTransactionController::class, 'destroy']);
        });
        Route::middleware(['permission:topup.verify'])->group(function () {
            Route::post('/api/topup-transactions/{topupTransaction}/verify', [TopupTransactionController::class, 'verify']);
        });
        Route::middleware(['permission:topup.dump'])->group(function () {
            Route::post('/api/topup-transactions/dump', [TopupTransactionController::class, 'dump']);
        });

        Route::middleware(['role_or_permission:admin|logs.read'])->group(function () {
            Route::get('/api/activity-logs', [ActivityLogController::class, 'index']);
        });
        Route::middleware(['role_or_permission:admin|logs.clear'])->group(function () {
            Route::delete('/api/activity-logs', [ActivityLogController::class, 'destroy']);
        });

        Route::middleware(['role_or_permission:admin|system.reset.read'])->group(function () {
            Route::get('/api/system-reset/preview', [SystemResetController::class, 'preview']);
        });
        Route::middleware(['role_or_permission:admin|system.reset.execute'])->group(function () {
            Route::post('/api/system-reset', [SystemResetController::class, 'execute']);
        });

        // Admin role (Spatie) — tidak bergantung permission branding.manage sudah di-seed
        Route::middleware(['role:admin'])->group(function () {
            Route::post('/api/branding/logo', [BrandingController::class, 'upload']);
            Route::delete('/api/branding/logo', [BrandingController::class, 'destroy']);

            Route::get('/api/login-backgrounds/manage', [LoginBackgroundController::class, 'index']);
            Route::post('/api/login-backgrounds/manage', [LoginBackgroundController::class, 'store']);
            Route::put('/api/login-backgrounds/manage/{loginBackground}', [LoginBackgroundController::class, 'update']);
            Route::delete('/api/login-backgrounds/manage/{loginBackground}', [LoginBackgroundController::class, 'destroy']);
        });
    });
});
