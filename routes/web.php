<?php

use App\Http\Controllers\AdminPlatformWorkspaceController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\SellerWorkspaceController;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

Route::redirect('/', '/login');

// Katalog publik (FR-CUS-01): lintas toko dan per toko
Volt::route('katalog', 'pages.catalog.index')->name('katalog');
Volt::route('store/{slug}', 'pages.catalog.index')->name('toko.katalog');

// Keranjang pembeli (Modul 8): disimpan di Redis, harga/stok direvalidasi dari database
Volt::route('keranjang', 'pages.cart.index')
    ->middleware('auth')
    ->name('keranjang');

// === TAMBAHAN RUTE PEMBAYARAN (MODUL 9) ===
Route::middleware(['auth'])->group(function () {
    Route::post('/payments/store', [PaymentController::class, 'store'])->name('payment.store');
    Route::get('/payment/{payment}', [PaymentController::class, 'show'])->name('payment.show');
    Route::post('/payment/{payment}/confirm', [PaymentController::class, 'confirm'])->name('payment.confirm');
});

// === RUTE WORKSPACE SELLER (PESANAN & LAPORAN PENJUALAN REAL-TIME) ===
Route::middleware(['auth'])->prefix('seller')->name('seller.')->group(function () {
    Route::get('/pesanan', [SellerWorkspaceController::class, 'orders'])->name('orders');
    Route::patch('/pesanan/{sellerOrder}/status', [SellerWorkspaceController::class, 'updateOrderStatus'])->name('orders.status');
    Route::get('/laporan-penjualan', [SellerWorkspaceController::class, 'salesReport'])->name('reports');
});

// === RUTE ADMIN PLATFORM (PEMECAHAN DANA & PENGGUNA / SELLER ADMIN) ===
Route::middleware(['auth'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/pemecahan-dana', [AdminPlatformWorkspaceController::class, 'fundSplits'])->name('fund-splits');
    Route::patch('/pemecahan-dana/{sellerOrder}/selesai', [AdminPlatformWorkspaceController::class, 'settleSplit'])->name('fund-splits.settle');
    Route::get('/pengguna', [AdminPlatformWorkspaceController::class, 'users'])->name('users');

     // Tambahan fitur: Komisi, Audit Transaksi, Setuju & Tolak Toko
    Route::get('/komisi', [AdminPlatformWorkspaceController::class, 'commissions'])->name('commissions');
    Route::post('/komisi', [AdminPlatformWorkspaceController::class, 'storeCommission'])->name('commissions.store');
    Route::get('/audit-transaksi', [AdminPlatformWorkspaceController::class, 'auditTransactions'])->name('audit-transactions');
    Route::patch('/tenant/{tenant}/setujui', [AdminPlatformWorkspaceController::class, 'approveTenant'])->name('tenants.approve');
    Route::patch('/tenant/{tenant}/tolak', [AdminPlatformWorkspaceController::class, 'rejectTenant'])->name('tenants.reject');
});

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

require __DIR__.'/auth.php';

// === TAMBAHAN UNTUK MODUL 4: RUTE TENANT DENGAN SCOPED BINDING ===
Route::middleware(['auth', 'tenant.context'])->group(function () {
    Route::prefix('tenant/{tenant:domain_slug}')->scopeBindings()->group(function () {
        // Contoh rute dashboard tenant
        Route::get('/dashboard', function ($tenant) {
            return "Selamat datang di Toko Buku: " . $tenant;
        })->name('tenant.dashboard');

        // Rute manajemen buku tenant
        Volt::route('/books', 'pages.seller.books')->name('tenant.books');
    });
});
