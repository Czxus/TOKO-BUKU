@php
    $tenant = auth()->user()->tenant;
    $ditolak = $tenant?->isRejected();
@endphp

<x-dashboard-layout
    title="{{ $ditolak ? 'Pendaftaran Toko Ditolak' : 'Menunggu Persetujuan' }}"
    subtitle="Status pendaftaran toko mitra Anda">
    <section class="max-w-2xl rounded-xl border {{ $ditolak ? 'border-red-300 bg-red-50' : 'border-amber-300 bg-amber-50' }} p-6 space-y-3">
        @if ($ditolak)
            <h2 class="font-serif text-xl font-semibold text-red-900">Pendaftaran {{ $tenant->nama_toko }} belum dapat disetujui</h2>
            @if ($tenant->catatan_penolakan)
                <p class="text-sm text-red-900"><span class="font-semibold">Alasan:</span> {{ $tenant->catatan_penolakan }}</p>
            @endif
            <p class="text-sm text-red-900">Silakan hubungi admin platform untuk mengajukan peninjauan ulang setelah data diperbaiki.</p>
        @else
            <h2 class="font-serif text-xl font-semibold text-amber-900">Pendaftaran {{ $tenant?->nama_toko ?? 'toko Anda' }} sedang ditinjau</h2>
            <p class="text-sm text-amber-900">Admin platform sedang memeriksa data toko Anda. Setelah disetujui, Anda dapat mengelola buku, stok, dan pesanan dari dasbor ini.</p>
            <p class="text-xs text-amber-800">Terkirim {{ $tenant?->created_at?->format('d M Y H:i') }}</p>
        @endif
    </section>
</x-dashboard-layout>
