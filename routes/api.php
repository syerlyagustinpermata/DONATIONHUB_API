<?php

use App\Http\Controllers\Api\AdminDonationController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DistributionController;
use App\Http\Controllers\Api\DonationController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\ProgramController;
use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\ForceJsonResponse;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| DonationHub API  (prefix otomatis: /api)
|--------------------------------------------------------------------------
*/

Route::middleware(ForceJsonResponse::class)->group(function () {

    // 80 - Register, Login, Logout
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    Route::middleware('auth:sanctum')->group(function () {

        Route::post('/logout', [AuthController::class, 'logout']);

        // 89 - Profil pengguna
        Route::get('/me', [ProfileController::class, 'show']);
        Route::match(['put', 'patch'], '/me', [ProfileController::class, 'update']);

        // 81 - Dashboard program donasi
        Route::get('/dashboard', [DashboardController::class, 'index']);

        // 82 - Kategori (lihat)
        Route::get('/categories', [CategoryController::class, 'index']);
        Route::get('/categories/{category}', [CategoryController::class, 'show']);

        // 84 - Search, filter, dan detail program
        Route::get('/programs', [ProgramController::class, 'index']);
        Route::get('/programs/{program}', [ProgramController::class, 'show']);
        Route::get('/programs/{program}/distributions', [DistributionController::class, 'byProgram']);

        // 85 - Kirim donasi + upload bukti pembayaran
        Route::post('/donations', [DonationController::class, 'store']);
        // 89 - Riwayat donasi (harus di atas /donations/{donation})
        Route::get('/donations/history', [DonationController::class, 'history']);
        // 88 - Status donasi
        Route::get('/donations/{donation}', [DonationController::class, 'show']);

        // 88 - Notifikasi
        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
        Route::patch('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);
        Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markAsRead']);

        /*
         |----------------------------------------------------------------------
         | Khusus Admin  (prefix: /api/admin)
         |----------------------------------------------------------------------
         */
        Route::prefix('admin')->middleware(AdminMiddleware::class)->group(function () {

            // 82 - Kelola kategori
            Route::post('/categories', [CategoryController::class, 'store']);
            Route::match(['put', 'patch'], '/categories/{category}', [CategoryController::class, 'update']);
            Route::delete('/categories/{category}', [CategoryController::class, 'destroy']);

            // 83 - CRUD program donasi dan target dana
            Route::post('/programs', [ProgramController::class, 'store']);
            Route::match(['put', 'patch', 'post'], '/programs/{program}', [ProgramController::class, 'update']);
            Route::delete('/programs/{program}', [ProgramController::class, 'destroy']);

            // 86 - Verifikasi donasi
            Route::get('/donations', [AdminDonationController::class, 'index']);
            Route::patch('/donations/{donation}/verify', [AdminDonationController::class, 'verify']);

            // 87 - Pencatatan penyaluran bantuan
            Route::get('/distributions', [DistributionController::class, 'index']);
            Route::post('/distributions', [DistributionController::class, 'store']);
            Route::get('/distributions/{distribution}', [DistributionController::class, 'show']);
            Route::delete('/distributions/{distribution}', [DistributionController::class, 'destroy']);
        });
    });
});
