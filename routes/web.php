<?php

use App\Http\Controllers\BookController;
use App\Http\Controllers\AdminPlatformWorkspaceController;
use App\Http\Controllers\BookPreviewController;
use App\Http\Controllers\PaymentController; // <-- TAMBAHKAN IMPORT INI DI BAGIAN ATAS
use App\Http\Controllers\SellerWorkspaceController;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;
use App\Http\Controllers\BuyerOrderController;

Route::redirect('/', '/login');

// Katalog publik (FR-CUS-01): lintas toko dan per toko
Volt::route('katalog', 'pages.catalog.index')->name('katalog');
Volt::route('store/{slug}', 'pages.catalog.index')->name('toko.katalog');

// Pratinjau e-book (publik): halaman pembaca + penyaji PDF cuplikan
Volt::route('buku/{id}/pratinjau', 'pages.catalog.preview')
    ->whereNumber('id')
    ->name('buku.pratinjau');
Route::get('buku/{id}/pratinjau/berkas', BookPreviewController::class)
    ->whereNumber('id')
    ->middleware('throttle:60,1')
    ->name('buku.pratinjau.berkas');

// Keranjang pembeli (Modul 8): disimpan di Redis, harga/stok direvalidasi dari database
Volt::route('keranjang', 'pages.cart.index')
    ->middleware('auth')
    ->name('keranjang');

// === PESANAN PEMBELI ===
Route::middleware(['auth'])->group(function () {
    Route::get('pesanan', [BuyerOrderController::class, 'index'])->name('buyer.orders');
    Route::get('pesanan/{order}', [BuyerOrderController::class, 'show'])->name('buyer.orders.show');
});

// === TAMBAHAN RUTE PEMBAYARAN (MODUL 9) ===
Route::middleware(['auth'])->group(function () {
    Route::post('/payments/store', [PaymentController::class, 'store'])->name('payment.store');
    Route::get('/payment/{payment}', [PaymentController::class, 'show'])->name('payment.show');
    Route::post('/payment/{payment}/confirm', [PaymentController::class, 'confirm'])->name('payment.confirm');
});

// === ADMIN PLATFORM (SUPER ADMIN) ===
// Otorisasi peran dilakukan di controller (abort_unless isAdminPlatform).
Route::middleware(['auth'])->prefix('admin')->name('admin.')
    ->controller(AdminPlatformWorkspaceController::class)
    ->group(function () {
        // Toko Mitra: tinjau pendaftaran tenant (setujui / tolak)
        Route::get('tenants', 'tenants')->name('tenants');
        Route::patch('tenants/{tenant}/approve', 'approveTenant')->name('tenants.approve');
        Route::patch('tenants/{tenant}/reject', 'rejectTenant')->name('tenants.reject');

        Route::get('users', 'users')->name('users');
        Route::get('commissions', 'commissions')->name('commissions');
        Route::post('commissions', 'storeCommission')->name('commissions.store');
        Route::get('audit-transactions', 'auditTransactions')->name('audit-transactions');
        Route::get('fund-splits', 'fundSplits')->name('fund-splits');
        Route::patch('fund-splits/{sellerOrder}/settle', 'settleSplit')->name('fund-splits.settle');
    });

// === WORKSPACE PENJUAL ===
Route::middleware(['auth'])->prefix('seller')->name('seller.')
    ->controller(SellerWorkspaceController::class)
    ->group(function () {
        Route::get('orders', 'orders')->name('orders');
        Route::patch('orders/{sellerOrder}/status', 'updateOrderStatus')->name('orders.status');
        Route::get('reports', 'salesReport')->name('reports');
    });

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

require __DIR__.'/auth.php';

Route::middleware(['auth', 'tenant.context'])->group(function () {
    Route::prefix('tenant/{tenant:domain_slug}')->scopeBindings()->group(function () {
        // Contoh rute dashboard tenant
        Route::get('/dashboard', function ($tenant) {
            return "Selamat datang di Toko Buku: " . $tenant;
        })->name('tenant.dashboard');

        // Rute manajemen buku tenant
        Volt::route('/books', 'pages.seller.books')->name('tenant.books');

        // Pratinjau & e-book: unggah PDF cuplikan dan berkas e-book lengkap
        Volt::route('/ebooks', 'pages.seller.ebooks')->name('tenant.ebooks');
    });
});
Route::view('informasi', 'informasi')
    ->middleware('auth')
    ->name('informasi');
