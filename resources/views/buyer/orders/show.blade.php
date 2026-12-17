@php
    $rupiah = fn (int $n) => 'Rp '.number_format($n, 0, ',', '.');
    $lunas = $order->status_pembayaran === 'dibayar';
    $warnaStatus = [
        'pending'      => 'bg-amber-100 text-amber-900',
        'diterima'     => 'bg-blue-100 text-blue-900',
        'diproses'     => 'bg-blue-100 text-blue-900',
        'siap_diambil' => 'bg-green-100 text-green-900',
        'dikirim'      => 'bg-green-100 text-green-900',
        'selesai'      => 'bg-stone-200 text-stone-800',
        'batal'        => 'bg-red-100 text-red-800',
    ];
@endphp

<x-dashboard-layout :title="'Pesanan '.$order->nomor_nota" :subtitle="$order->created_at->format('d M Y, H:i')">
    <a href="{{ route('buyer.orders') }}" wire:navigate class="text-sm font-medium text-hijau hover:underline">&larr; Kembali ke Pesanan Saya</a>

    <div class="grid gap-6 lg:grid-cols-3 lg:items-start">
        <div class="space-y-4 lg:col-span-2">
            @foreach ($order->sellerOrders as $so)
                <section class="rounded-xl border border-[#E4DED0] bg-white overflow-hidden">
                    <div class="flex items-baseline justify-between gap-3 bg-[#E4EEE9] px-4 py-3">
                        <h2 class="text-sm font-extrabold uppercase tracking-wide text-hijau">{{ $so->tenant?->nama_toko ?? 'Toko' }}</h2>
                        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $warnaStatus[$so->status_pesanan] ?? 'bg-stone-100 text-stone-800' }}">
                            {{ ucfirst(str_replace('_', ' ', $so->status_pesanan)) }}
                        </span>
                    </div>

                    <ul class="divide-y divide-[#E4DED0]">
                        @foreach ($so->items as $item)
                            @php $cover = $covers[$item->book_id] ?? null; @endphp
                            <li class="flex gap-3 p-4">
                                <div class="grid size-16 shrink-0 place-items-center overflow-hidden rounded bg-[#E4EEE9]">
                                    @if ($cover)
                                        <img src="{{ asset('storage/'.$cover) }}" alt="Sampul {{ $item->judul_snapshot }}" class="h-full w-full object-cover">
                                    @else
                                        <span class="font-serif text-2xl font-bold text-hijau/40" aria-hidden="true">{{ mb_strtoupper(mb_substr($item->judul_snapshot, 0, 1)) }}</span>
                                    @endif
                                </div>

                                <div class="min-w-0 flex-1 flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="font-serif font-semibold leading-snug line-clamp-2">{{ $item->judul_snapshot }}</p>
                                        <p class="text-xs text-gray-600">{{ $rupiah($item->harga_satuan) }} &times; {{ $item->jumlah }}</p>
                                    </div>
                                    <p class="shrink-0 font-semibold">{{ $rupiah($item->lineTotal()) }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ul>

                    @if ($so->nomor_resi)
                        <p class="border-t border-[#E4DED0] px-4 py-3 text-xs text-gray-600">
                            Pengiriman: <strong>{{ $so->kurir }}</strong> &middot; Resi: <strong>{{ $so->nomor_resi }}</strong>
                        </p>
                    @endif
                </section>
            @endforeach
        </div>

        <aside class="space-y-3 rounded-xl border border-[#E4DED0] bg-white p-4 lg:sticky lg:top-4" aria-label="Ringkasan pesanan">
            <h2 class="font-serif text-lg font-semibold">Ringkasan</h2>

            <dl class="space-y-2 text-sm">
                <div class="flex justify-between"><dt class="text-gray-600">Subtotal buku</dt><dd class="font-medium">{{ $rupiah($order->sellerOrders->sum('subtotal_buku')) }}</dd></div>
                @if ($order->biaya_layanan > 0)
                    <div class="flex justify-between"><dt class="text-gray-600">Biaya layanan</dt><dd class="font-medium">{{ $rupiah($order->biaya_layanan) }}</dd></div>
                @endif
                <div class="flex justify-between border-t border-[#E4DED0] pt-2 text-base"><dt class="font-semibold">Total</dt><dd class="font-bold">{{ $rupiah($order->total_tagihan) }}</dd></div>
            </dl>

            <div class="rounded-lg border border-[#E4DED0] bg-[#FBF8F1] p-3 text-sm">
                <p class="text-xs text-gray-600">Status pembayaran</p>
                <span class="mt-1 inline-block rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $lunas ? 'bg-green-100 text-green-800' : 'bg-amber-100 text-amber-800' }}">
                    {{ $lunas ? 'Lunas' : 'Menunggu pembayaran' }}
                </span>
            </div>

            @if (! $lunas && $order->payment)
                <a href="{{ route('payment.show', $order->payment->id) }}"
                   class="inline-flex h-11 w-full items-center justify-center rounded-lg bg-hijau text-sm font-semibold text-white hover:bg-hijau-tua">
                    Lanjut ke Pembayaran
                </a>
            @endif
        </aside>
    </div>
</x-dashboard-layout>