<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookkeepingController;
use App\Http\Controllers\SaleTransactionController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\TopupTransactionController;
use App\Http\Controllers\UserManagementController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('login');
});

Route::get('/auth.js', fn () => response()->file(base_path('auth.js')));
Route::get('/app.js', fn () => response()->file(base_path('app.js')));
Route::get('/header.js', fn () => response()->file(base_path('header.js')));
Route::get('/header.css', fn () => response()->file(base_path('header.css')));

Route::view('/login', 'login');
Route::view('/index', 'index');
Route::view('/siswa', 'siswa');
Route::view('/users', 'users');
Route::view('/topup', 'topup');
Route::view('/topup-verifikasi', 'topup-verifikasi');
Route::view('/pos', 'pos');
Route::view('/produk', 'produk');
Route::view('/pembukuan', 'pembukuan');
Route::view('/log', 'log');
Route::view('/tahun', 'tahun');
Route::view('/biodata', 'biodata');

Route::redirect('/login.html', '/login');
Route::redirect('/index.html', '/index');
Route::redirect('/siswa.html', '/siswa');
Route::redirect('/users.html', '/users');
Route::redirect('/topup.html', '/topup');
Route::redirect('/topup-verifikasi.html', '/topup-verifikasi');
Route::redirect('/pos.html', '/pos');
Route::redirect('/produk.html', '/produk');
Route::redirect('/pembukuan.html', '/pembukuan');
Route::redirect('/log.html', '/log');
Route::redirect('/tahun.html', '/tahun');
Route::redirect('/biodata.html', '/biodata');

Route::post('/api/login', [AuthController::class, 'login'])
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);

Route::post('/api/logout', [AuthController::class, 'logout'])
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);

Route::withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class])
    ->group(function () {
        Route::get('/api/students', [StudentController::class, 'index']);
        Route::get('/api/students/template', [StudentController::class, 'downloadTemplate']);
        Route::post('/api/students/import', [StudentController::class, 'import']);
        Route::post('/api/students', [StudentController::class, 'store']);
        Route::put('/api/students/{uid}', [StudentController::class, 'update']);
        Route::delete('/api/students/{uid}', [StudentController::class, 'destroy']);

        Route::get('/api/manage-users', [UserManagementController::class, 'index']);
        Route::post('/api/manage-users', [UserManagementController::class, 'store']);
        Route::put('/api/manage-users/{user}', [UserManagementController::class, 'update']);
        Route::delete('/api/manage-users/{user}', [UserManagementController::class, 'destroy']);

        Route::get('/api/pembukuan/years', [BookkeepingController::class, 'years']);
        Route::get('/api/pembukuan/summary', [BookkeepingController::class, 'summary']);
        Route::post('/api/sale-transactions', [SaleTransactionController::class, 'store']);

        Route::get('/api/topup-transactions', [TopupTransactionController::class, 'index']);
        Route::post('/api/topup-transactions', [TopupTransactionController::class, 'store']);
        Route::put('/api/topup-transactions/{topupTransaction}', [TopupTransactionController::class, 'update']);
        Route::delete('/api/topup-transactions/{topupTransaction}', [TopupTransactionController::class, 'destroy']);
        Route::post('/api/topup-transactions/dump', [TopupTransactionController::class, 'dump']);
        Route::post('/api/topup-transactions/{topupTransaction}/verify', [TopupTransactionController::class, 'verify']);
    });
