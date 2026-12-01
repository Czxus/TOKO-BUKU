@php
    use App\Models\Book;
    use App\Models\SellerOrder;

    $user = auth()->user();
    $tenantId = $user->tenant_id;
    $namaToko = $user->tenant?->nama_toko ?? 'Toko Anda';

    // 1. Query asli kartu ringkasan khusus toko yang sedang login
    $pesananBaruCount = SellerOrder::where('tenant_id', $tenantId)
        ->where('status_pesanan', 'pending')
        ->count();

    $perluDikirimCount = SellerOrder::where('tenant_id', $tenantId)
        ->where('status_pesanan', 'diproses')
        ->count();

    $stokMenipisBooks = Book::where('tenant_id', $tenantId)
        ->where('stok', '<', 10)
        ->orderBy('stok')
        ->get();

    // Penjualan bulan ini: dihitung real-time hanya dari pesanan yang sudah lunas dibayar pembeli
    $penjualanBulanIni = SellerOrder::where('tenant_id', $tenantId)
        ->whereMonth('created_at', now()->month)
        ->whereYear('created_at', now()->year)
        ->whereHas('order', fn ($q) => $q->where('status_pembayaran', 'lunas'))
        ->sum('pendapatan_tenant');

    $ringkasan = [
        ['Pesanan baru', (string) $pesananBaruCount, 'Menunggu diproses'],
        ['Perlu dikirim', (string) $perluDikirimCount, 'Input resi diperlukan'],
        ['Stok menipis', (string) $stokMenipisBooks->count(), 'Di bawah 10 eksemplar'],
        ['Penjualan bulan ini', 'Rp ' . number_format($penjualanBulanIni, 0, ',', '.'), 'Pendapatan bersih lunas'],
    ];

    // 2. Query asli pesanan masuk terbaru untuk toko ini (kosong jika belum ada pesanan)
    $pesananMasuk = SellerOrder::with(['order.user', 'items'])
        ->where('tenant_id', $tenantId)
        ->latest()
        ->take(5)
        ->get();

    $warnaStatus = [
        'pending'  => 'bg-amber-100 text-amber-900',
        'diproses' => 'bg-blue-100 text-blue-900',
        'dikirim'  => 'bg-green-100 text-green-900',
        'selesai'  => 'bg-stone-200 text-stone-800',
    ];
@endphp

<x-dashboard-layout :title="'Selamat datang, '.$namaToko" subtitle="Ringkasan pesanan dan stok hari ini">
    <x-slot name="actions">
        <a href="{{ $user->tenant ? route('tenant.books', $user->tenant->domain_slug) : '#' }}" class="hidden sm:inline-flex h-11 items-center gap-2 rounded-lg bg-hijau px-4 text-sm font-semibold text-white hover:bg-hijau-tua">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            Tambah buku
        </a>
    </x-slot>

    <!-- Kartu ringkasan -->
    <section class="grid grid-cols-2 xl:grid-cols-4 gap-4">
        @foreach ($ringkasan as [$label, $nilai, $ket])
            <div class="rounded-xl border border-[#E4DED0] bg-white px-5 py-4">
                <p class="text-sm font-medium text-gray-600">{{ $label }}</p>
                <p class="mt-2 font-serif text-2xl xl:text-3xl font-semibold">{{ $nilai }}</p>
                <p class="mt-1 text-xs text-gray-600">{{ $ket }}</p>
            </div>
        @endforeach
    </section>

    <div class="grid gap-4 xl:grid-cols-[1fr_340px]">
        <!-- Pesanan masuk -->
        <section class="rounded-xl border border-[#E4DED0] bg-white">
            <div class="flex items-center justify-between px-5 py-4">
                <h2 class="font-serif text-lg font-semibold">Pesanan masuk</h2>
                <a href="{{ route('seller.orders') }}" class="text-sm font-semibold text-hijau hover:underline">Lihat semua</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] text-sm">
                    <thead class="bg-[#F1EDE3] text-left text-xs font-semibold text-gray-600">
                        <tr>
                            <th class="px-5 py-2.5">No. pesanan</th>
                            <th class="px-3 py-2.5">Pembeli</th>
                            <th class="px-3 py-2.5">Item</th>
                            <th class="px-3 py-2.5">Subtotal</th>
                            <th class="px-3 py-2.5">Status</th>
                            <th class="px-5 py-2.5">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E4DED0]">
                        @forelse ($pesananMasuk as $so)
                            @php
                                $firstItem = $so->items->first();
                                $extraCount = $so->items->count() - 1;
                                $itemText = $firstItem
                                    ? $firstItem->judul_snapshot . ($extraCount > 0 ? " +{$extraCount}" : '')
                                    : '-';
                                $statusKey = strtolower($so->status_pesanan ?? 'pending');
                                $labelStatus = ucfirst($statusKey);
                                $teksAksi = match ($statusKey) {
                                    'pending'  => 'Proses',
                                    'diproses' => 'Input resi',
                                    default    => 'Lihat',
                                };
                            @endphp
                            <tr>
                                <td class="px-5 py-3.5 font-medium">{{ $so->order?->nomor_nota ?? 'ORD-'.$so->id }}</td>
                                <td class="px-3 py-3.5">{{ $so->order?->user?->name ?? 'Pembeli' }}</td>
                                <td class="px-3 py-3.5">{{ $itemText }}</td>
                                <td class="px-3 py-3.5">Rp {{ number_format($so->subtotal_buku, 0, ',', '.') }}</td>
                                <td class="px-3 py-3.5">
                                    <span class="inline-block rounded-full px-2.5 py-1 text-xs font-semibold {{ $warnaStatus[$statusKey] ?? 'bg-stone-100 text-stone-800' }}">
                                        {{ $labelStatus }}
                                    </span>
                                    @if ($so->order?->status_pembayaran === 'lunas')
                                        <span class="ml-1 text-[11px] font-semibold text-green-700">✓ Lunas</span>
                                    @else
                                        <span class="ml-1 text-[11px] text-amber-700">(Belum bayar)</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5">
                                    <a href="{{ route('seller.orders') }}" class="inline-block rounded-md px-3 py-1.5 text-xs font-semibold {{ in_array($statusKey, ['dikirim', 'selesai']) ? 'border border-[#A9B5B2] text-tinta' : 'bg-hijau text-white' }}">
                                        {{ $teksAksi }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-8 text-center text-sm text-gray-500">
                                    Belum ada pesanan masuk untuk {{ $namaToko }}.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Stok menipis -->
        <section class="rounded-xl border border-[#E4DED0] bg-white self-start">
            <div class="flex items-center justify-between px-5 py-4">
                <h2 class="font-serif text-lg font-semibold">Stok menipis</h2>
                <a href="{{ $user->tenant ? route('tenant.books', $user->tenant->domain_slug) : '#' }}" class="text-sm font-semibold text-hijau hover:underline">Kelola</a>
            </div>
            <ul>
                @forelse ($stokMenipisBooks->take(5) as $book)
                    <li class="flex items-center gap-3 px-5 py-3">
                        <div class="h-12 w-9 rounded bg-[#D5E3DF]" aria-hidden="true"></div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold">{{ $book->judul }}</p>
                            <p class="text-xs text-gray-600">ISBN {{ $book->isbn ?? '-' }}</p>
                        </div>
                        <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $book->stok < 5 ? 'bg-amber-100 text-amber-900' : 'bg-stone-200 text-stone-800' }}">Sisa {{ $book->stok }}</span>
                    </li>
                @empty
                    <li class="px-5 py-6 text-center text-xs text-gray-500">Semua stok buku aman (≥ 10).</li>
                @endforelse
            </ul>
        </section>
    </div>
</x-dashboard-layout>