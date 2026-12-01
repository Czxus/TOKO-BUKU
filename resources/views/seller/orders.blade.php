@php
    $namaToko = auth()->user()->tenant?->nama_toko ?? 'Toko Anda';
    $warnaStatus = [
        'pending'  => 'bg-amber-100 text-amber-900',
        'diproses' => 'bg-blue-100 text-blue-900',
        'dikirim'  => 'bg-green-100 text-green-900',
        'selesai'  => 'bg-stone-200 text-stone-800',
    ];
@endphp

<x-dashboard-layout :title="'Pesanan - '.$namaToko" subtitle="Kelola pesanan masuk dan pengiriman buku">
    @if(session('success'))
        <div class="mb-4 rounded-lg bg-green-100 px-4 py-3 text-sm font-medium text-green-900">
            {{ session('success') }}
        </div>
    @endif

    <div class="mb-4 flex flex-wrap gap-2">
        @foreach (['' => 'Semua', 'pending' => 'Pending', 'diproses' => 'Diproses', 'dikirim' => 'Dikirim', 'selesai' => 'Selesai'] as $key => $label)
            <a href="{{ route('seller.orders', $key ? ['status' => $key] : []) }}"
               class="rounded-lg px-3.5 py-2 text-xs font-semibold {{ ($statusFilter ?? '') === $key ? 'bg-hijau text-white' : 'border border-[#E4DED0] bg-white text-gray-700 hover:bg-[#F1EDE3]' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <section class="rounded-xl border border-[#E4DED0] bg-white overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-sm">
                <thead class="bg-[#F1EDE3] text-left text-xs font-semibold text-gray-600">
                    <tr>
                        <th class="px-5 py-3">No. Nota & Tanggal</th>
                        <th class="px-3 py-3">Pembeli</th>
                        <th class="px-3 py-3">Daftar Buku</th>
                        <th class="px-3 py-3">Subtotal</th>
                        <th class="px-3 py-3">Pembayaran</th>
                        <th class="px-3 py-3">Status</th>
                        <th class="px-5 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E4DED0]">
                    @forelse ($orders as $so)
                        @php $statusKey = strtolower($so->status_pesanan ?? 'pending'); @endphp
                        <tr>
                            <td class="px-5 py-4">
                                <p class="font-semibold">{{ $so->order?->nomor_nota ?? 'ORD-'.$so->id }}</p>
                                <p class="text-xs text-gray-500">{{ $so->created_at->format('d M Y, H:i') }}</p>
                            </td>
                            <td class="px-3 py-4">{{ $so->order?->user?->name ?? 'Pembeli' }}</td>
                            <td class="px-3 py-4">
                                <ul class="space-y-1 text-xs">
                                    @foreach ($so->items as $item)
                                        <li>• {{ $item->judul_snapshot }} <strong>({{ $item->jumlah }}x)</strong></li>
                                    @endforeach
                                </ul>
                            </td>
                            <td class="px-3 py-4 font-semibold">Rp {{ number_format($so->subtotal_buku, 0, ',', '.') }}</td>
                            <td class="px-3 py-4">
                                @if ($so->order?->status_pembayaran === 'lunas')
                                    <span class="rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-semibold text-green-800">Lunas</span>
                                @else
                                    <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">Menunggu</span>
                                @endif
                            </td>
                            <td class="px-3 py-4">
                                <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $warnaStatus[$statusKey] ?? 'bg-stone-100' }}">
                                    {{ ucfirst($statusKey) }}
                                </span>
                                @if ($so->nomor_resi)
                                    <p class="mt-1 text-[11px] text-gray-600">{{ $so->kurir }}: {{ $so->nomor_resi }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                @if ($statusKey === 'pending')
                                    <form action="{{ route('seller.orders.status', $so->id) }}" method="POST">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="action" value="proses">
                                        <button type="submit" class="rounded-md bg-hijau px-3 py-1.5 text-xs font-semibold text-white hover:bg-hijau-tua">Proses</button>
                                    </form>
                                @elseif ($statusKey === 'diproses')
                                    <form action="{{ route('seller.orders.status', $so->id) }}" method="POST" class="flex flex-col gap-1.5">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="action" value="kirim">
                                        <input type="text" name="kurir" placeholder="Kurir (JNE/J&T)" required class="w-32 rounded border border-gray-300 px-2 py-1 text-xs">
                                        <input type="text" name="nomor_resi" placeholder="Nomor Resi" required class="w-32 rounded border border-gray-300 px-2 py-1 text-xs">
                                        <button type="submit" class="rounded-md bg-hijau px-2.5 py-1 text-xs font-semibold text-white">Kirim Resi</button>
                                    </form>
                                @elseif ($statusKey === 'dikirim')
                                    <form action="{{ route('seller.orders.status', $so->id) }}" method="POST">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="action" value="selesai">
                                        <button type="submit" class="rounded-md border border-[#A9B5B2] px-3 py-1.5 text-xs font-semibold hover:bg-stone-100">Tandai Selesai</button>
                                    </form>
                                @else
                                    <span class="text-xs text-gray-500">Selesai</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-gray-500">
                                Tidak ada pesanan untuk toko Anda saat ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-dashboard-layout>