<x-dashboard-layout title="Pemecahan Dana" subtitle="Rincian pembagian nilai transaksi, komisi platform, dan hak pendapatan tiap toko">
    @if (session('success'))
        <div class="rounded-lg border border-green-300 bg-green-100 px-4 py-3 text-sm font-medium text-green-900">
            {{ session('success') }}
        </div>
    @endif

    <!-- Kartu Ringkasan Pemecahan Dana (Transaksi Lunas) -->
    <section class="grid grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="rounded-xl border border-[#E4DED0] bg-white px-5 py-4">
            <p class="text-sm font-medium text-gray-600">Bruto Lunas</p>
            <p class="mt-2 font-serif text-2xl xl:text-3xl font-semibold">Rp {{ number_format($totalBrutoLunas, 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-gray-600">Dari {{ $jumlahTransaksiLunas }} sub-pesanan lunas</p>
        </div>
        <div class="rounded-xl border border-[#E4DED0] bg-white px-5 py-4">
            <p class="text-sm font-medium text-gray-600">Komisi Platform</p>
            <p class="mt-2 font-serif text-2xl xl:text-3xl font-semibold text-amber-800">Rp {{ number_format($totalKomisiPlatform, 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-gray-600">Bagian platform tersimpan</p>
        </div>
        <div class="rounded-xl border border-[#E4DED0] bg-white px-5 py-4">
            <p class="text-sm font-medium text-gray-600">Hak Dana Seller</p>
            <p class="mt-2 font-serif text-2xl xl:text-3xl font-semibold text-hijau">Rp {{ number_format($totalHakSeller, 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-gray-600">Siap / sudah dipecah ke toko</p>
        </div>
        <div class="rounded-xl border border-[#E4DED0] bg-white px-5 py-4">
            <p class="text-sm font-medium text-gray-600">Toko Mitra Terdaftar</p>
            <p class="mt-2 font-serif text-2xl xl:text-3xl font-semibold">{{ $tenants->count() }}</p>
            <p class="mt-1 text-xs text-gray-600">Dapat difilter per toko</p>
        </div>
    </section>

    <!-- Filter Toko & Status Pembayaran -->
    <section class="rounded-xl border border-[#E4DED0] bg-white p-4">
        <form method="GET" action="{{ route('admin.fund-splits') }}" class="flex flex-wrap items-center gap-3">
            <div>
                <label for="tenant_id" class="block text-xs font-medium text-gray-600 mb-1">Toko (Tenant)</label>
                <select id="tenant_id" name="tenant_id" onchange="this.form.submit()" class="rounded-lg border border-[#E4DED0] bg-white px-3 py-2 text-sm">
                    <option value="">Semua Toko</option>
                    @foreach ($tenants as $tenant)
                        <option value="{{ $tenant->id }}" @selected((string) $tenantFilter === (string) $tenant->id)>
                            {{ $tenant->nama_toko }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="payment_status" class="block text-xs font-medium text-gray-600 mb-1">Status Pembayaran</label>
                <select id="payment_status" name="payment_status" onchange="this.form.submit()" class="rounded-lg border border-[#E4DED0] bg-white px-3 py-2 text-sm">
                    <option value="all" @selected($paymentFilter === 'all')>Semua</option>
                    <option value="lunas" @selected($paymentFilter === 'lunas')>Lunas</option>
                    <option value="menunggu" @selected($paymentFilter === 'menunggu')>Menunggu Bayar</option>
                </select>
            </div>

            @if ($tenantFilter || ($paymentFilter && $paymentFilter !== 'all'))
                <div class="self-end">
                    <a href="{{ route('admin.fund-splits') }}" class="inline-flex h-10 items-center rounded-lg border border-[#A9B5B2] px-3.5 text-xs font-semibold text-tinta hover:bg-[#F1EDE3]">
                        Reset Filter
                    </a>
                </div>
            @endif
        </form>
    </section>

    <!-- Tabel Rincian Pemecahan Dana -->
    <section class="rounded-xl border border-[#E4DED0] bg-white overflow-hidden">
        <div class="px-5 py-4 border-b border-[#E4DED0]">
            <h2 class="font-serif text-lg font-semibold">Daftar Pemecahan Dana per Sub-Pesanan</h2>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[880px] text-sm">
                <thead class="bg-[#F1EDE3] text-left text-xs font-semibold text-gray-600">
                    <tr>
                        <th class="px-5 py-3">No. Nota</th>
                        <th class="px-3 py-3">Toko Penjual</th>
                        <th class="px-3 py-3">Subtotal Buku</th>
                        <th class="px-3 py-3">Komisi Platform</th>
                        <th class="px-3 py-3">Pendapatan Seller</th>
                        <th class="px-3 py-3">Status Bayar & Pesanan</th>
                        <th class="px-5 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E4DED0]">
                    @forelse ($splits as $split)
                        @php
                            $isPaid = ($split->order?->status_pembayaran === 'lunas');
                            $statusPesanan = strtolower($split->status_pesanan ?? 'pending');
                        @endphp
                        <tr>
                            <td class="px-5 py-3.5">
                                <p class="font-semibold">{{ $split->order?->nomor_nota ?? 'ORD-' . $split->order_id }}</p>
                                <p class="text-xs text-gray-500">{{ $split->created_at?->format('d M Y, H:i') }}</p>
                            </td>
                            <td class="px-3 py-3.5">
                                <p class="font-medium">{{ $split->tenant?->nama_toko ?? 'Toko #' . $split->tenant_id }}</p>
                                <p class="text-xs text-gray-500">{{ $split->order?->user?->name ?? '-' }}</p>
                            </td>
                            <td class="px-3 py-3.5 font-medium">
                                Rp {{ number_format((int) $split->subtotal_buku, 0, ',', '.') }}
                            </td>
                            <td class="px-3 py-3.5 text-amber-800">
                                Rp {{ number_format((int) $split->komisi_platform, 0, ',', '.') }}
                            </td>
                            <td class="px-3 py-3.5 font-semibold text-hijau">
                                Rp {{ number_format((int) $split->pendapatan_tenant, 0, ',', '.') }}
                            </td>
                            <td class="px-3 py-3.5">
                                @if ($isPaid)
                                    <span class="inline-block rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-semibold text-green-800">Lunas</span>
                                @else
                                    <span class="inline-block rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">Menunggu</span>
                                @endif
                                <span class="ml-1 inline-block rounded-full bg-stone-100 px-2.5 py-0.5 text-xs font-medium text-gray-700">
                                    {{ ucfirst($statusPesanan) }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
                                @if ($isPaid && $statusPesanan !== 'selesai')
                                    <form action="{{ route('admin.fund-splits.settle', $split->id) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="rounded-md bg-hijau px-3 py-1.5 text-xs font-semibold text-white hover:bg-hijau-tua">
                                            Selesaikan Dana
                                        </button>
                                    </form>
                                @elseif ($statusPesanan === 'selesai')
                                    <span class="text-xs font-semibold text-green-700">Terselesaikan</span>
                                @else
                                    <span class="text-xs text-gray-400">Menunggu bayar</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-gray-500">
                                Belum ada data pemecahan dana untuk filter ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-dashboard-layout>