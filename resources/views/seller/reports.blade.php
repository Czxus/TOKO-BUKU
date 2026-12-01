@php
    $namaToko = auth()->user()->tenant?->nama_toko ?? 'Toko Anda';
@endphp

<x-dashboard-layout :title="'Laporan Penjualan - '.$namaToko" subtitle="Data real-time dari transaksi pesanan yang sudah dibayar lunas">
    <div class="mb-4 flex items-center justify-between">
        <form method="GET" action="{{ route('seller.reports') }}" class="flex items-center gap-2">
            <label for="bulan" class="text-sm font-medium text-gray-700">Periode Bulan:</label>
            <input type="month" id="bulan" name="bulan" value="{{ $bulan }}" onchange="this.form.submit()"
                   class="rounded-lg border border-[#E4DED0] bg-white px-3 py-1.5 text-sm">
        </form>
    </div>

    <section class="mb-6 grid grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="rounded-xl border border-[#E4DED0] bg-white px-5 py-4">
            <p class="text-sm font-medium text-gray-600">Total Omzet Kotor</p>
            <p class="mt-2 font-serif text-2xl font-semibold">Rp {{ number_format($totalOmzetKotor, 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-gray-500">Sebelum potongan platform</p>
        </div>
        <div class="rounded-xl border border-[#E4DED0] bg-white px-5 py-4">
            <p class="text-sm font-medium text-gray-600">Potongan Komisi</p>
            <p class="mt-2 font-serif text-2xl font-semibold text-amber-800">- Rp {{ number_format($totalKomisi, 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-gray-500">Biaya layanan platform</p>
        </div>
        <div class="rounded-xl border border-[#E4DED0] bg-white px-5 py-4">
            <p class="text-sm font-medium text-gray-600">Pendapatan Bersih</p>
            <p class="mt-2 font-serif text-2xl font-semibold text-hijau">Rp {{ number_format($totalPendapatanBersih, 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-gray-500">Hak saldo toko Anda</p>
        </div>
        <div class="rounded-xl border border-[#E4DED0] bg-white px-5 py-4">
            <p class="text-sm font-medium text-gray-600">Buku Terjual</p>
            <p class="mt-2 font-serif text-2xl font-semibold">{{ $totalBukuTerjual }} eks</p>
            <p class="mt-1 text-xs text-gray-500">Dari {{ $paidOrders->count() }} transaksi lunas</p>
        </div>
    </section>

    <section class="rounded-xl border border-[#E4DED0] bg-white overflow-hidden">
        <div class="px-5 py-4 border-b border-[#E4DED0]">
            <h2 class="font-serif text-lg font-semibold">Rincian Transaksi Lunas ({{ \Carbon\Carbon::parse($bulan.'-01')->translatedFormat('F Y') }})</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[700px] text-sm">
                <thead class="bg-[#F1EDE3] text-left text-xs font-semibold text-gray-600">
                    <tr>
                        <th class="px-5 py-3">No. Nota</th>
                        <th class="px-3 py-3">Waktu Bayar</th>
                        <th class="px-3 py-3">Pembeli</th>
                        <th class="px-3 py-3">Item Terjual</th>
                        <th class="px-3 py-3">Subtotal</th>
                        <th class="px-3 py-3">Komisi</th>
                        <th class="px-5 py-3">Pendapatan Bersih</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E4DED0]">
                    @forelse ($paidOrders as $po)
                        <tr>
                            <td class="px-5 py-3.5 font-semibold">{{ $po->order?->nomor_nota }}</td>
                            <td class="px-3 py-3.5 text-xs text-gray-600">
                                {{ $po->order?->payment?->payment_time?->format('d M Y, H:i') ?? $po->updated_at->format('d M Y, H:i') }}
                            </td>
                            <td class="px-3 py-3.5">{{ $po->order?->user?->name ?? 'Pembeli' }}</td>
                            <td class="px-3 py-3.5 text-xs">
                                @foreach ($po->items as $item)
                                    <div>{{ $item->judul_snapshot }} ({{ $item->jumlah }}x)</div>
                                @endforeach
                            </td>
                            <td class="px-3 py-3.5">Rp {{ number_format($po->subtotal_buku, 0, ',', '.') }}</td>
                            <td class="px-3 py-3.5 text-amber-800">Rp {{ number_format($po->komisi_platform, 0, ',', '.') }}</td>
                            <td class="px-5 py-3.5 font-semibold text-hijau">Rp {{ number_format($po->pendapatan_tenant, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-gray-500">
                                Belum ada transaksi yang lunas dibayar pada periode ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-dashboard-layout>