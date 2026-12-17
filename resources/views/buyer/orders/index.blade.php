@php
    $rupiah = fn (int $n) => 'Rp '.number_format($n, 0, ',', '.');
@endphp

<x-dashboard-layout title="Pesanan Saya" subtitle="Riwayat pesanan dan isi buku yang Anda beli">
    @if ($orders->isEmpty())
        <div class="rounded-xl border border-[#E4DED0] bg-white px-6 py-12 text-center space-y-3 max-w-3xl">
            <p class="font-serif text-xl font-semibold">Belum ada pesanan</p>
            <p class="text-sm text-gray-600">Pesanan akan muncul di sini setelah Anda checkout dari keranjang.</p>
            <a href="{{ route('katalog') }}" wire:navigate class="inline-flex h-11 items-center rounded-lg bg-hijau px-4 text-sm font-semibold text-white hover:bg-hijau-tua">Jelajahi katalog</a>
        </div>
    @else
        <div class="space-y-4 max-w-3xl">
            @foreach ($orders as $order)
                @php
                    $lunas = $order->status_pembayaran === 'dibayar';
                    $items = $order->sellerOrders->flatMap->items;
                @endphp

                {{-- Seluruh kartu bisa diklik menuju detail pesanan --}}
                <a href="{{ route('buyer.orders.show', $order) }}" wire:navigate
                   class="block rounded-xl border border-[#E4DED0] bg-white overflow-hidden transition hover:border-hijau hover:shadow-sm">
                    <div class="flex items-baseline justify-between gap-3 bg-[#E4EEE9] px-4 py-3">
                        <h2 class="text-sm font-extrabold uppercase tracking-wide text-hijau">{{ $order->nomor_nota }}</h2>
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $lunas ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-800' }}">
                            {{ $lunas ? 'Lunas' : 'Menunggu pembayaran' }}
                        </span>
                    </div>

                    <div class="p-4 space-y-3">
                        <p class="text-xs text-gray-600">{{ $order->created_at->format('d M Y, H:i') }}</p>

                        <ul class="space-y-1 text-sm">
                            @foreach ($items->take(3) as $item)
                                <li class="flex justify-between gap-3">
                                    <span class="font-serif font-semibold truncate">{{ $item->judul_snapshot }}</span>
                                    <span class="shrink-0 text-gray-600">{{ $item->jumlah }}x</span>
                                </li>
                            @endforeach
                            @if ($items->count() > 3)
                                <li class="text-xs text-gray-600">+ {{ $items->count() - 3 }} buku lainnya</li>
                            @endif
                        </ul>

                        <div class="flex items-center justify-between border-t border-[#E4DED0] pt-3 text-sm">
                            <span class="text-gray-600">Total</span>
                            <span class="flex items-center gap-3">
                                <span class="font-bold">{{ $rupiah($order->total_tagihan) }}</span>
                                <span class="text-sm font-medium text-hijau">Lihat detail &rarr;</span>
                            </span>
                        </div>
                    </div>
                </a>
            @endforeach
        </div>
    @endif
</x-dashboard-layout>