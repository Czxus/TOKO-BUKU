<x-dashboard-layout title="Komisi Platform" subtitle="Atur persentase komisi default dan komisi khusus per toko mitra">
    @if (session('success'))
        <div class="rounded-lg border border-green-300 bg-green-100 px-4 py-3 text-sm font-medium text-green-900">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-lg border border-red-300 bg-red-100 px-4 py-3 text-sm font-medium text-red-900">
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @php
        $rateDefaultPersen = $defaultScheme ? ((float) $defaultScheme->persen_komisi * 100) : 10;
    @endphp

    <!-- Kartu Ringkasan Komisi -->
    <section class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="rounded-xl border border-[#E4DED0] bg-white px-5 py-4">
            <p class="text-sm font-medium text-gray-600">Komisi Platform Default</p>
            <p class="mt-2 font-serif text-2xl xl:text-3xl font-semibold text-hijau">
                {{ rtrim(rtrim(number_format($rateDefaultPersen, 2, ',', '.'), '0'), ',') }}%
            </p>
            <p class="mt-1 text-xs text-gray-600">
                {{ $defaultScheme ? 'Berlaku sejak '.$defaultScheme->berlaku_mulai?->format('d M Y, H:i') : 'Menggunakan fallback sistem 10%' }}
            </p>
        </div>

        <div class="rounded-xl border border-[#E4DED0] bg-white px-5 py-4">
            <p class="text-sm font-medium text-gray-600">Komisi Khusus Toko</p>
            <p class="mt-2 font-serif text-2xl xl:text-3xl font-semibold">{{ $activeTenantSchemes->count() }}</p>
            <p class="mt-1 text-xs text-gray-600">Skema aktif di luar rate default</p>
        </div>

        <div class="rounded-xl border border-[#E4DED0] bg-white px-5 py-4">
            <p class="text-sm font-medium text-gray-600">Total Komisi Terkumpul</p>
            <p class="mt-2 font-serif text-2xl xl:text-3xl font-semibold text-amber-800">
                Rp {{ number_format($totalKomisiTerkumpul, 0, ',', '.') }}
            </p>
            <p class="mt-1 text-xs text-gray-600">Dari seluruh transaksi lunas</p>
        </div>
    </section>

    <div class="grid gap-4 xl:grid-cols-[400px_1fr]">
        <!-- Form Tambah / Ubah Komisi -->
        <section class="rounded-xl border border-[#E4DED0] bg-white p-5 self-start">
            <h2 class="font-serif text-lg font-semibold">Atur Ketentuan Komisi</h2>
            <p class="mt-1 text-xs text-gray-600">Perubahan berlaku untuk transaksi baru tanpa mengubah transaksi yang sudah selesai.</p>

            <form action="{{ route('admin.commissions.store') }}" method="POST" class="mt-4 space-y-4">
                @csrf

                <div>
                    <label for="tenant_id" class="block text-sm font-medium">Target Toko</label>
                    <select id="tenant_id" name="tenant_id" class="mt-1 h-11 w-full rounded-lg border border-[#A9B5B2] bg-white px-3 text-sm">
                        <option value="">Semua Toko (Komisi Default Platform)</option>
                        @foreach ($tenants as $tenant)
                            <option value="{{ $tenant->id }}" @selected(old('tenant_id') == $tenant->id)>
                                {{ $tenant->nama_toko }} ({{ $tenant->domain_slug }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="persen_komisi" class="block text-sm font-medium">Persentase Komisi (%)</label>
                    <input id="persen_komisi" type="number" name="persen_komisi" step="0.1" min="0" max="100"
                           value="{{ old('persen_komisi', $rateDefaultPersen) }}"
                           placeholder="Contoh: 7.5" required
                           class="mt-1 h-11 w-full rounded-lg border border-[#A9B5B2] px-3 text-sm">
                    <p class="mt-1 text-xs text-gray-500">Masukkan angka 0 sampai 100 (misal 7.5 untuk 7,5%).</p>
                </div>

                <div>
                    <label for="berlaku_mulai" class="block text-sm font-medium">Berlaku Mulai (Opsional)</label>
                    <input id="berlaku_mulai" type="datetime-local" name="berlaku_mulai"
                           value="{{ old('berlaku_mulai') }}"
                           class="mt-1 h-11 w-full rounded-lg border border-[#A9B5B2] px-3 text-sm">
                    <p class="mt-1 text-xs text-gray-500">Kosongkan agar langsung berlaku saat ini.</p>
                </div>

                <button type="submit" class="inline-flex h-11 w-full items-center justify-center rounded-lg bg-hijau px-4 text-sm font-semibold text-white hover:bg-hijau-tua">
                    Simpan Ketentuan Komisi
                </button>
            </form>
        </section>

        <!-- Riwayat & Skema Komisi -->
        <section class="rounded-xl border border-[#E4DED0] bg-white overflow-hidden">
            <div class="px-5 py-4 border-b border-[#E4DED0]">
                <h2 class="font-serif text-lg font-semibold">Riwayat Skema Komisi</h2>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[680px] text-sm">
                    <thead class="bg-[#F1EDE3] text-left text-xs font-semibold text-gray-600">
                        <tr>
                            <th class="px-5 py-3">Cakupan</th>
                            <th class="px-3 py-3">Tarif</th>
                            <th class="px-3 py-3">Berlaku Mulai</th>
                            <th class="px-3 py-3">Berlaku Sampai</th>
                            <th class="px-5 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E4DED0]">
                        @forelse ($riwayatKomisi as $scheme)
                            @php
                                $persen = (float) $scheme->persen_komisi * 100;
                                $masihAktif = $scheme->berlaku_mulai <= now()
                                    && ($scheme->berlaku_sampai === null || $scheme->berlaku_sampai >= now());
                            @endphp
                            <tr>
                                <td class="px-5 py-3.5">
                                    @if ($scheme->tenant)
                                        <p class="font-semibold">{{ $scheme->tenant->nama_toko }}</p>
                                        <p class="text-xs text-gray-500">Khusus toko</p>
                                    @else
                                        <p class="font-semibold text-hijau">Default Platform</p>
                                        <p class="text-xs text-gray-500">Semua toko tanpa tarif khusus</p>
                                    @endif
                                </td>
                                <td class="px-3 py-3.5 font-semibold">
                                    {{ rtrim(rtrim(number_format($persen, 2, ',', '.'), '0'), ',') }}%
                                </td>
                                <td class="px-3 py-3.5 text-xs text-gray-600">
                                    {{ $scheme->berlaku_mulai?->format('d M Y, H:i') ?? '-' }}
                                </td>
                                <td class="px-3 py-3.5 text-xs text-gray-600">
                                    {{ $scheme->berlaku_sampai?->format('d M Y, H:i') ?? 'Sekarang' }}
                                </td>
                                <td class="px-5 py-3.5">
                                    @if ($masihAktif)
                                        <span class="inline-block rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-semibold text-green-900">Aktif</span>
                                    @elseif ($scheme->berlaku_mulai > now())
                                        <span class="inline-block rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-900">Terjadwal</span>
                                    @else
                                        <span class="inline-block rounded-full bg-stone-200 px-2.5 py-0.5 text-xs font-semibold text-stone-700">Nonaktif</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-10 text-center text-gray-500">
                                    Belum ada skema komisi tersimpan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-dashboard-layout>
