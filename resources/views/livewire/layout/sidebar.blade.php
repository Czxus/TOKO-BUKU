<?php

use App\Livewire\Actions\Logout;
use Livewire\Volt\Component;

new class extends Component
{
    /**
     * Keluar dari aplikasi.
     */
    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect('/', navigate: true);
    }
}; ?>

@php
    $user = auth()->user();

    // Menu per peran. Ganti '#' dengan route() setelah halamannya dibuat.
    if ($user->isAdminPlatform()) {
        $peran = 'Admin Platform';
        $menu = [
            ['Dasbor', route('dashboard'), 'M3 11 12 3l9 8v10H3z'],
            ['Toko Mitra (Tenant)', route('admin.tenants'), 'M3 9l2-5h14l2 5M4 9v11h16V9M9 20v-6h6v6', \App\Models\Tenant::query()->where('status', 'inactive')->count()],
            ['Komisi', route('admin.commissions'), 'M19 5 5 19M7 7m-2 0a2 2 0 1 0 4 0a2 2 0 1 0-4 0M17 17m-2 0a2 2 0 1 0 4 0a2 2 0 1 0-4 0'],
            ['Audit Transaksi', route('admin.audit-transactions'), 'M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01'],
            ['Pemecahan Dana', route('admin.fund-splits'), 'M3 7h16a2 2 0 0 1 2 2v10H5a2 2 0 0 1-2-2zM3 7V5a2 2 0 0 1 2-2h12M16 14h2'],
            ['Pengguna', route('admin.users'), 'M9 8m-3.5 0a3.5 3.5 0 1 0 7 0a3.5 3.5 0 1 0-7 0M2 20c0-3.5 3-6 7-6s7 2.5 7 6'],
        ];
    } elseif ($user->isSellerAdmin() && ! $user->tenant?->isActive()) {
        // Toko belum disetujui admin platform: hanya dasbor status pendaftaran.
        $peran = 'Calon Mitra';
        $menu = [
            ['Status Pendaftaran', route('dashboard'), 'M3 11 12 3l9 8v10H3z'],
        ];
    } elseif ($user->isSellerAdmin()) {
        $peran = 'Penjual';
        $bukuUrl = $user->tenant ? route('tenant.books', $user->tenant->domain_slug) : '#';
        $ebookUrl = $user->tenant ? route('tenant.ebooks', $user->tenant->domain_slug) : '#';
        $menu = [
            ['Dasbor', route('dashboard'), 'M3 11 12 3l9 8v10H3z'],
            ['Buku & Stok', $bukuUrl, 'M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15H6.5A2.5 2.5 0 0 0 4 20.5zM4 20.5A2.5 2.5 0 0 0 6.5 23H20v-5'],
            ['Pesanan', route('seller.orders'), 'M21 8 12 3 3 8v8l9 5 9-5zM3 8l9 5 9-5M12 13v8'],
            ['Pratinjau & E-book', $ebookUrl, 'M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12zM12 12m-3 0a3 3 0 1 0 6 0a3 3 0 1 0-6 0'],
            ['Laporan Penjualan', route('seller.reports'), 'M4 20V10M10 20V4M16 20v-7M22 20H2'],
            ['Pengaturan Toko', '#', 'M12 12m-3 0a3 3 0 1 0 6 0a3 3 0 1 0-6 0M12 2v3M12 19v3M2 12h3M19 12h3'],
        ];
    } else {
        $peran = 'Pembeli';
        $menu = [
            ['Beranda', route('dashboard'), 'M3 11 12 3l9 8v10H3z'],
            ['Katalog Buku', route('katalog'), 'M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15H6.5A2.5 2.5 0 0 0 4 20.5zM4 20.5A2.5 2.5 0 0 0 6.5 23H20v-5'],
            ['Keranjang', route('keranjang'), 'M6 6h15l-1.5 9h-12zM6 6 5 3H2M9 20m-1 0a1 1 0 1 0 2 0a1 1 0 1 0-2 0M18 20m-1 0a1 1 0 1 0 2 0a1 1 0 1 0-2 0'],
            ['Pesanan Saya', route('buyer.orders'), 'M21 8 12 3 3 8v8l9 5 9-5zM3 8l9 5 9-5M12 13v8'],
        ];
    }

    $namaToko = $user->tenant?->nama_toko;
@endphp

<aside x-data="{ open: false }" class="bg-hijau text-krem lg:w-60 lg:shrink-0 lg:min-h-screen lg:sticky lg:top-0 lg:h-screen flex flex-col">
    <div class="flex items-center justify-between px-5 py-5 lg:py-7">
        <a href="{{ route('dashboard') }}" wire:navigate class="flex items-center gap-2.5">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#F2B45A" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15H6.5A2.5 2.5 0 0 0 4 20.5z"/><path d="M4 20.5A2.5 2.5 0 0 0 6.5 23H20v-5"/><path d="M9 8h7"/></svg>
            <span class="font-serif text-xl font-bold">Toko Buku</span>
        </a>
        <button type="button" class="lg:hidden p-2 rounded-md hover:bg-hijau-tua" x-on:click="open = ! open" aria-label="Buka menu">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
    </div>

    <div :class="open ? 'flex' : 'hidden'" class="lg:flex flex-col flex-1 px-5 pb-5 gap-6">
        <div class="rounded-lg bg-hijau-tua px-3 py-3">
            <p class="text-xs text-[#D5E3DF]">{{ $namaToko ? 'Toko aktif' : 'Masuk sebagai' }}</p>
            <p class="text-sm font-semibold text-white">{{ $namaToko ?? $peran }}</p>
        </div>

        <nav class="flex flex-col gap-1">
            @foreach ($menu as $item)
                @php
                    [$label, $url, $ikon, $badge] = array_pad($item, 4, null);
                    $aktif = $url !== '#' && (url()->current() === $url || str_starts_with(url()->current(), $url . '/'));
                @endphp
                <a href="{{ $url }}" @if ($url !== '#') wire:navigate @endif
                   class="flex items-center gap-3 rounded-lg px-3 h-11 text-sm font-medium {{ $aktif ? 'bg-krem text-hijau font-semibold' : 'text-[#D5E3DF] hover:bg-hijau-tua' }}">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $ikon }}"/></svg>
                    {{ $label }}
                    @if (! empty($badge))
                        <span class="ml-auto rounded-full bg-amber-buku px-2 py-0.5 text-xs font-semibold text-tinta">{{ $badge }}</span>
                    @endif
                </a>
            @endforeach
        </nav>

        <div class="mt-auto border-t border-white/15 pt-4">
            <p class="px-3 text-sm font-semibold text-white truncate">{{ $user->name }}</p>
            <p class="px-3 text-xs text-[#D5E3DF] truncate mb-2">{{ $user->email }}</p>
            <button wire:click="logout" type="button" class="flex w-full items-center gap-3 rounded-lg px-3 h-11 text-sm font-medium text-[#D5E3DF] hover:bg-hijau-tua">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg>
                Keluar
            </button>
        </div>
    </div>
</aside>
