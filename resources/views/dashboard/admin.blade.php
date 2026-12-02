@php
    use App\Models\CommissionScheme;
    use App\Models\Order;
    use App\Models\SellerOrder;
    use App\Models\Tenant;
    use Carbon\Carbon;

    $now = Carbon::now();

    $tokoAktifCount = Tenant::query()->where('status', 'active')->count();
    $tokoMenunggu = Tenant::query()->where('status', 'inactive')->latest()->get();

    $nilaiTransaksiBulanIni = (int) Order::query()
        ->whereIn('status_pembayaran', ['lunas', 'dibayar'])
        ->whereMonth('created_at', $now->month)
        ->whereYear('created_at', $now->year)
        ->sum('total_tagihan');

    $komisiPlatformBulanIni = (int) SellerOrder::query()
        ->whereHas('order', function ($query) use ($now): void {
            $query->whereIn('status_pembayaran', ['lunas', 'dibayar'])
                ->whereMonth('created_at', $now->month)
                ->whereYear('created_at', $now->year);
        })
        ->sum('komisi_platform');

    $pembayaranTertundaCount = Order::query()->where('status_pembayaran', 'menunggu')->count();

    $ringkasan = [
        ['Toko mitra aktif', (string) $tokoAktifCount, $tokoMenunggu->count().' menunggu persetujuan'],
        ['Nilai transaksi bulan ini', 'Rp '.number_format($nilaiTransaksiBulanIni, 0, ',', '.'), 'Transaksi lunas bulan ini'],
        ['Komisi platform', 'Rp '.number_format($komisiPlatformBulanIni, 0, ',', '.'), 'Pendapatan komisi bulan ini'],
        ['Pembayaran tertunda', (string) $pembayaranTertundaCount, 'Menunggu konfirmasi/callback'],
    ];

    // Grafik 7 hari terakhir (data asli)
    $hariIndo = [
        'Mon' => 'Sen',
        'Tue' => 'Sel',
        'Wed' => 'Rab',
        'Thu' => 'Kam',
        'Fri' => 'Jum',
        'Sat' => 'Sab',
        'Sun' => 'Min',
    ];
    $harianOrders = Order::query()
        ->whereIn('status_pembayaran', ['lunas', 'dibayar'])
        ->where('created_at', '>=', $now->copy()->subDays(6)->startOfDay())
        ->get(['total_tagihan', 'created_at'])
        ->groupBy(fn ($o) => $o->created_at->format('Y-m-d'));

    $grafikRaw = collect(range(6, 0))->map(function (int $offset) use ($now, $hariIndo, $harianOrders): array {
        $tanggal = $now->copy()->subDays($offset);
        $key = $tanggal->format('Y-m-d');
        $total = (int) ($harianOrders->get($key)?->sum('total_tagihan') ?? 0);

        return [
            'hari' => $hariIndo[$tanggal->format('D')] ?? $tanggal->format('D'),
            'total' => $total,
            'hari_ini' => $offset === 0,
        ];
    });
    $maxGrafik = max(1, (int) $grafikRaw->max('total'));

    // Skema komisi default aktif
    $komisiDefault = CommissionScheme::query()
        ->whereNull('tenant_id')
        ->where('berlaku_mulai', '<=', $now)
        ->where(function ($query) use ($now): void {
            $query->whereNull('berlaku_sampai')
                ->orWhere('berlaku_sampai', '>=', $now);
        })
        ->latest('berlaku_mulai')
        ->first();
    $persenDefault = $komisiDefault ? ((float) $komisiDefault->persen_komisi * 100) : 10;

    // 5 Transaksi terbaru untuk Audit transaksi terbaru
    $transaksiTerbaru = Order::query()
        ->with(['user', 'payment', 'sellerOrders.tenant'])
        ->latest()
        ->take(5)
        ->get();
@endphp

<x-dashboard-layout title="Ringkasan platform" subtitle="Pantau toko mitra, komisi, dan transaksi lintas penjual">
    @if (session('success'))
        <div class="rounded-lg border border-green-300 bg-green-100 px-4 py-3 text-sm font-medium text-green-900">
            {{ session('success') }}
        </div>
    @endif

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

    <div class="grid gap-4 xl:grid-cols-[1fr_400px]">
        <!-- Grafik -->
        <section class="rounded-xl border border-[#E4DED0] bg-white px-5 py-4">
            <h2 class="font-serif text-lg font-semibold">Nilai transaksi 7 hari terakhir</h2>
            <div class="mt-6 flex h-48 items-end justify-between gap-3">
                @foreach ($grafikRaw as $bar)
                    @php
                        $tinggiPx = $bar['total'] > 0 ? max(18, (int) round(($bar['total'] / $maxGrafik) * 150)) : 10;
                    @endphp
                    <div class="flex flex-1 flex-col items-center gap-2" title="Rp {{ number_format($bar['total'], 0, ',', '.') }}">
                        <div class="w-full max-w-[44px] rounded {{ $bar['hari_ini'] ? 'bg-hijau' : 'bg-[#7FA8A1]' }}" style="height: {{ $tinggiPx }}px"></div>
                        <span class="text-xs text-gray-600">{{ $bar['hari'] }}</span>
                    </div>
                @endforeach
            </div>
        </section>

        <!-- Pendaftaran tenant (Setuju & Tolak) -->
        <section class="rounded-xl border border-[#E4DED0] bg-white self-start">
            <div class="flex items-center justify-between px-5 py-4">
                <h2 class="font-serif text-lg font-semibold">Pendaftaran toko baru</h2>
                <a href="{{ route('admin.tenants') }}" class="text-xs font-semibold text-hijau hover:underline">Semua toko mitra</a>
            </div>
            <ul class="divide-y divide-[#E4DED0]">
                @forelse ($tokoMenunggu as $tenant)
                    <li class="flex items-center gap-2 px-5 py-3">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold">{{ $tenant->nama_toko }}</p>
                            <p class="truncate text-xs text-gray-600">{{ $tenant->domain_slug }}.tokobuku.com</p>
                        </div>

                        <form action="{{ route('admin.tenants.approve', $tenant->id) }}" method="POST"
                              onsubmit="return confirm('Setujui toko {{ addslashes($tenant->nama_toko) }}?')">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="rounded-md bg-hijau px-3 py-1.5 text-xs font-semibold text-white hover:bg-hijau-tua">
                                Setujui
                            </button>
                        </form>

                        <a href="{{ route('admin.tenants', ['status' => 'menunggu', 'q' => $tenant->domain_slug]) }}"
                           class="rounded-md border border-[#A9B5B2] px-3 py-1.5 text-xs font-semibold text-tinta hover:bg-[#F1EDE3]">
                            Tinjau
                        </a>
                    </li>
                @empty
                    <li class="px-5 py-6 text-center text-xs text-gray-500">
                        Tidak ada pendaftaran toko baru yang menunggu persetujuan.
                    </li>
                @endforelse
            </ul>
            <div class="flex items-center justify-between border-t border-[#E4DED0] px-5 py-3.5 text-sm">
                <span class="text-gray-600">Komisi platform default</span>
                <a href="{{ route('admin.commissions') }}" class="font-semibold text-hijau hover:underline">
                    {{ rtrim(rtrim(number_format($persenDefault, 2, ',', '.'), '0'), ',') }}%
                </a>
            </div>
        </section>
    </div>

    <!-- Audit transaksi -->
    <section class="rounded-xl border border-[#E4DED0] bg-white">
        <div class="flex items-center justify-between px-5 py-4">
            <h2 class="font-serif text-lg font-semibold">Audit transaksi terbaru</h2>
            <a href="{{ route('admin.audit-transactions') }}" class="text-sm font-semibold text-hijau hover:underline">Lihat semua</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-sm">
                <thead class="bg-[#F1EDE3] text-left text-xs font-semibold text-gray-600">
                    <tr>
                        <th class="px-5 py-2.5">No. nota</th>
                        <th class="px-3 py-2.5">Pembeli</th>
                        <th class="px-3 py-2.5">Toko</th>
                        <th class="px-3 py-2.5">Total</th>
                        <th class="px-3 py-2.5">Metode</th>
                        <th class="px-3 py-2.5">Status</th>
                        <th class="px-5 py-2.5">Waktu</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E4DED0]">
                    @forelse ($transaksiTerbaru as $order)
                        @php
                            $tokoNames = $order->sellerOrders
                                ->map(fn ($so) => $so->tenant?->nama_toko ?? 'Toko #'.$so->tenant_id)
                                ->unique()
                                ->values();
                            $tokoText = $tokoNames->isEmpty()
                                ? '-'
                                : ($tokoNames->count() > 1 ? $tokoNames->first().' +'.($tokoNames->count() - 1).' toko' : $tokoNames->first());

                            $metode = strtoupper((string) ($order->payment?->payment_method ?? '-'));
                            $statusRaw = strtolower((string) $order->status_pembayaran);

                            if (in_array($statusRaw, ['lunas', 'dibayar'], true)) {
                                $statusLabel = 'Sukses';
                                $warnaBadge = 'bg-green-100 text-green-900';
                            } elseif ($statusRaw === 'batal') {
                                $statusLabel = 'Gagal';
                                $warnaBadge = 'bg-red-100 text-red-900';
                            } else {
                                $statusLabel = 'Menunggu';
                                $warnaBadge = 'bg-amber-100 text-amber-900';
                            }
                        @endphp
                        <tr>
                            <td class="px-5 py-3.5 font-medium">{{ $order->nomor_nota }}</td>
                            <td class="px-3 py-3.5">{{ $order->user?->name ?? 'Pembeli' }}</td>
                            <td class="px-3 py-3.5">{{ $tokoText }}</td>
                            <td class="px-3 py-3.5">Rp {{ number_format((int) $order->total_tagihan, 0, ',', '.') }}</td>
                            <td class="px-3 py-3.5">{{ $metode === 'CASH' ? 'Tunai' : $metode }}</td>
                            <td class="px-3 py-3.5">
                                <span class="inline-block rounded-full px-2.5 py-1 text-xs font-semibold {{ $warnaBadge }}">
                                    {{ $statusLabel }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-xs text-gray-600">{{ $order->created_at?->format('d M, H:i') ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-8 text-center text-sm text-gray-500">
                                Belum ada transaksi tercatat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-dashboard-layout>
