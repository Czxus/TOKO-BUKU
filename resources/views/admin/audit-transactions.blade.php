<x-dashboard-layout title="Audit Transaksi" subtitle="Pantau seluruh transaksi lintas toko beserta jejak audit aktivitas platform">
    <!-- Kartu Ringkasan -->
    <section class="grid grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="rounded-xl border border-[#E4DED0] bg-white px-5 py-4">
            <p class="text-sm font-medium text-gray-600">Total Transaksi</p>
            <p class="mt-2 font-serif text-2xl xl:text-3xl font-semibold">{{ $totalTransaksi }}</p>
            <p class="mt-1 text-xs text-gray-600">Semua pesanan tercatat</p>
        </div>
        <div class="rounded-xl border border-[#E4DED0] bg-white px-5 py-4">
            <p class="text-sm font-medium text-gray-600">Transaksi Lunas</p>
            <p class="mt-2 font-serif text-2xl xl:text-3xl font-semibold text-hijau">{{ $transaksiLunas }}</p>
            <p class="mt-1 text-xs text-gray-600">Pembayaran terverifikasi</p>
        </div>
        <div class="rounded-xl border border-[#E4DED0] bg-white px-5 py-4">
            <p class="text-sm font-medium text-gray-600">Menunggu Pembayaran</p>
            <p class="mt-2 font-serif text-2xl xl:text-3xl font-semibold text-amber-800">{{ $transaksiMenunggu }}</p>
            <p class="mt-1 text-xs text-gray-600">Belum dibayar / pending</p>
        </div>
        <div class="rounded-xl border border-[#E4DED0] bg-white px-5 py-4">
            <p class="text-sm font-medium text-gray-600">Nilai Transaksi Lunas</p>
            <p class="mt-2 font-serif text-2xl xl:text-3xl font-semibold">Rp {{ number_format($nilaiTransaksiLunas, 0, ',', '.') }}</p>
            <p class="mt-1 text-xs text-gray-600">Akumulasi tagihan lunas</p>
        </div>
    </section>

    <!-- Filter Audit Transaksi -->
    <section class="rounded-xl border border-[#E4DED0] bg-white p-4">
        <form method="GET" action="{{ route('admin.audit-transactions') }}" class="flex flex-wrap items-end gap-3">
            <div class="min-w-[200px] flex-1">
                <label for="q" class="block text-xs font-medium text-gray-600 mb-1">No. Nota / Pembeli</label>
                <input id="q" type="text" name="q" value="{{ $search }}" placeholder="Cari INV-... atau nama pembeli"
                       class="h-10 w-full rounded-lg border border-[#E4DED0] bg-white px-3 text-sm">
            </div>

            <div>
                <label for="tenant_id" class="block text-xs font-medium text-gray-600 mb-1">Toko (Tenant)</label>
                <select id="tenant_id" name="tenant_id" class="h-10 rounded-lg border border-[#E4DED0] bg-white px-3 text-sm">
                    <option value="">Semua Toko</option>
                    @foreach ($tenants as $tenant)
                        <option value="{{ $tenant->id }}" @selected((string) $tenantFilter === (string) $tenant->id)>
                            {{ $tenant->nama_toko }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="status" class="block text-xs font-medium text-gray-600 mb-1">Status</label>
                <select id="status" name="status" class="h-10 rounded-lg border border-[#E4DED0] bg-white px-3 text-sm">
                    <option value="all" @selected($statusFilter === 'all')>Semua Status</option>
                    <option value="lunas" @selected($statusFilter === 'lunas')>Sukses / Lunas</option>
                    <option value="menunggu" @selected($statusFilter === 'menunggu')>Menunggu</option>
                    <option value="batal" @selected($statusFilter === 'batal')>Batal / Gagal</option>
                </select>
            </div>

            <div>
                <label for="dari" class="block text-xs font-medium text-gray-600 mb-1">Dari Tanggal</label>
                <input id="dari" type="date" name="dari" value="{{ $tanggalDari }}"
                       class="h-10 rounded-lg border border-[#E4DED0] bg-white px-3 text-sm">
            </div>

            <div>
                <label for="sampai" class="block text-xs font-medium text-gray-600 mb-1">Sampai Tanggal</label>
                <input id="sampai" type="date" name="sampai" value="{{ $tanggalSampai }}"
                       class="h-10 rounded-lg border border-[#E4DED0] bg-white px-3 text-sm">
            </div>

            <div class="flex items-center gap-2">
                <button type="submit" class="h-10 rounded-lg bg-hijau px-4 text-xs font-semibold text-white hover:bg-hijau-tua">
                    Terapkan
                </button>
                @if ($search !== '' || $tenantFilter || $statusFilter !== 'all' || $tanggalDari || $tanggalSampai)
                    <a href="{{ route('admin.audit-transactions') }}" class="inline-flex h-10 items-center rounded-lg border border-[#A9B5B2] px-3.5 text-xs font-semibold text-tinta hover:bg-[#F1EDE3]">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </section>

    <!-- Tabel Transaksi -->
    <section class="rounded-xl border border-[#E4DED0] bg-white overflow-hidden">
        <div class="flex items-center justify-between px-5 py-4 border-b border-[#E4DED0]">
            <h2 class="font-serif text-lg font-semibold">Daftar Transaksi Lintas Toko</h2>
            <span class="text-xs text-gray-500">Total {{ $orders->total() }} transaksi</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[920px] text-sm">
                <thead class="bg-[#F1EDE3] text-left text-xs font-semibold text-gray-600">
                    <tr>
                        <th class="px-5 py-3">No. nota</th>
                        <th class="px-3 py-3">Pembeli</th>
                        <th class="px-3 py-3">Toko</th>
                        <th class="px-3 py-3">Total</th>
                        <th class="px-3 py-3">Komisi</th>
                        <th class="px-3 py-3">Metode</th>
                        <th class="px-3 py-3">Status</th>
                        <th class="px-5 py-3">Waktu</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E4DED0]">
                    @forelse ($orders as $order)
                        @php
                            $tokoNames = $order->sellerOrders
                                ->map(fn ($so) => $so->tenant?->nama_toko ?? 'Toko #'.$so->tenant_id)
                                ->unique()
                                ->values();
                            $tokoText = $tokoNames->isEmpty()
                                ? '-'
                                : ($tokoNames->count() > 1 ? $tokoNames->first().' +'.($tokoNames->count() - 1).' toko' : $tokoNames->first());

                            $totalKomisi = (int) $order->sellerOrders->sum('komisi_platform');
                            $metode = strtoupper((string) ($order->payment?->payment_method ?? '-'));
                            $statusRaw = strtolower((string) $order->status_pembayaran);

                            if (in_array($statusRaw, ['lunas', 'dibayar'], true)) {
                                $statusLabel = 'Sukses';
                                $badgeClass = 'bg-green-100 text-green-900';
                            } elseif ($statusRaw === 'batal') {
                                $statusLabel = 'Batal';
                                $badgeClass = 'bg-red-100 text-red-900';
                            } else {
                                $statusLabel = 'Menunggu';
                                $badgeClass = 'bg-amber-100 text-amber-900';
                            }
                        @endphp
                        <tr>
                            <td class="px-5 py-3.5 font-semibold">{{ $order->nomor_nota }}</td>
                            <td class="px-3 py-3.5">
                                <p>{{ $order->user?->name ?? 'Pembeli' }}</p>
                                <p class="text-xs text-gray-500">{{ $order->user?->email ?? '-' }}</p>
                            </td>
                            <td class="px-3 py-3.5">{{ $tokoText }}</td>
                            <td class="px-3 py-3.5 font-medium">Rp {{ number_format((int) $order->total_tagihan, 0, ',', '.') }}</td>
                            <td class="px-3 py-3.5 text-amber-800">Rp {{ number_format($totalKomisi, 0, ',', '.') }}</td>
                            <td class="px-3 py-3.5">{{ $metode === 'CASH' ? 'Tunai' : $metode }}</td>
                            <td class="px-3 py-3.5">
                                <span class="inline-block rounded-full px-2.5 py-1 text-xs font-semibold {{ $badgeClass }}">
                                    {{ $statusLabel }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-gray-600">{{ $order->created_at?->format('d M Y, H:i') ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-5 py-10 text-center text-gray-500">
                                Belum ada transaksi yang sesuai filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-5 py-4 border-t border-[#E4DED0]">
            {{ $orders->links() }}
        </div>
    </section>

    <!-- Log Aktivitas Sistem (audit_logs) -->
    <section class="rounded-xl border border-[#E4DED0] bg-white overflow-hidden">
        <div class="px-5 py-4 border-b border-[#E4DED0]">
            <h2 class="font-serif text-lg font-semibold">Jejak Audit Sistem Terbaru</h2>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-sm">
                <thead class="bg-[#F1EDE3] text-left text-xs font-semibold text-gray-600">
                    <tr>
                        <th class="px-5 py-3">Waktu</th>
                        <th class="px-3 py-3">Aktor</th>
                        <th class="px-3 py-3">Entitas</th>
                        <th class="px-3 py-3">Aksi</th>
                        <th class="px-5 py-3">Toko Terkait</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E4DED0]">
                    @forelse ($auditLogs as $log)
                        <tr>
                            <td class="px-5 py-3 text-xs text-gray-600">{{ $log->logged_at?->format('d M Y, H:i') ?? '-' }}</td>
                            <td class="px-3 py-3">{{ $log->actor?->name ?? 'Sistem' }}</td>
                            <td class="px-3 py-3 font-medium">{{ $log->entity }} #{{ $log->entity_id ?? '-' }}</td>
                            <td class="px-3 py-3">
                                <span class="inline-block rounded-full bg-stone-100 px-2.5 py-0.5 text-xs font-semibold text-tinta">
                                    {{ $log->action }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-xs text-gray-600">
                                {{ $log->tenant_id ? ($tenantNames[$log->tenant_id] ?? 'Tenant #'.$log->tenant_id) : 'Platform' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-gray-500">
                                Belum ada catatan audit sistem.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-dashboard-layout>
