<x-dashboard-layout title="Toko Mitra" subtitle="Tinjau pendaftaran toko baru: setujui agar tampil di platform, atau tolak beserta alasannya">
    <style>[x-cloak] { display: none !important; }</style>

    @if (session('success'))
        <div class="rounded-lg border border-green-300 bg-green-100 px-4 py-3 text-sm font-medium text-green-900">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="rounded-lg border border-red-300 bg-red-100 px-4 py-3 text-sm font-medium text-red-900">
            {{ session('error') }}
        </div>
    @endif

    <!-- Kartu ringkasan -->
    <section class="grid grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="rounded-xl border border-[#E4DED0] bg-white px-5 py-4">
            <p class="text-sm font-medium text-gray-600">Menunggu Persetujuan</p>
            <p class="mt-2 font-serif text-2xl xl:text-3xl font-semibold text-amber-800">{{ $jumlahMenunggu }}</p>
            <p class="mt-1 text-xs text-gray-600">Perlu ditinjau</p>
        </div>
        <div class="rounded-xl border border-[#E4DED0] bg-white px-5 py-4">
            <p class="text-sm font-medium text-gray-600">Toko Aktif</p>
            <p class="mt-2 font-serif text-2xl xl:text-3xl font-semibold text-hijau">{{ $jumlahAktif }}</p>
            <p class="mt-1 text-xs text-gray-600">Tampil di katalog</p>
        </div>
        <div class="rounded-xl border border-[#E4DED0] bg-white px-5 py-4">
            <p class="text-sm font-medium text-gray-600">Ditolak</p>
            <p class="mt-2 font-serif text-2xl xl:text-3xl font-semibold">{{ $jumlahDitolak }}</p>
            <p class="mt-1 text-xs text-gray-600">Bisa disetujui ulang</p>
        </div>
        <div class="rounded-xl border border-[#E4DED0] bg-white px-5 py-4">
            <p class="text-sm font-medium text-gray-600">Total Pendaftar</p>
            <p class="mt-2 font-serif text-2xl xl:text-3xl font-semibold">{{ $jumlahMenunggu + $jumlahAktif + $jumlahDitolak }}</p>
            <p class="mt-1 text-xs text-gray-600">Seluruh toko mitra</p>
        </div>
    </section>

    <!-- Filter status & pencarian -->
    <section class="rounded-xl border border-[#E4DED0] bg-white p-4">
        <form method="GET" action="{{ route('admin.tenants') }}" class="flex flex-wrap items-center justify-between gap-3">
            <input type="hidden" name="status" value="{{ $statusFilter }}">

            <div class="flex flex-wrap gap-2">
                @foreach (['menunggu' => 'Menunggu ('.$jumlahMenunggu.')', 'aktif' => 'Aktif ('.$jumlahAktif.')', 'ditolak' => 'Ditolak ('.$jumlahDitolak.')', 'semua' => 'Semua'] as $kunci => $label)
                    <a href="{{ route('admin.tenants', ['status' => $kunci, 'q' => $search]) }}"
                       class="rounded-lg px-3.5 py-2 text-xs font-semibold {{ $statusFilter === $kunci ? 'bg-hijau text-white' : 'border border-[#E4DED0] bg-white text-gray-700 hover:bg-[#F1EDE3]' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>

            <div class="flex items-center gap-2">
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari toko, pemilik, atau email..."
                       class="w-64 rounded-lg border border-[#E4DED0] bg-white px-3 py-2 text-sm">
                <button type="submit" class="rounded-lg bg-hijau px-4 py-2 text-xs font-semibold text-white hover:bg-hijau-tua">Cari</button>
                @if ($search !== '')
                    <a href="{{ route('admin.tenants', ['status' => $statusFilter]) }}" class="rounded-lg border border-[#A9B5B2] px-3 py-2 text-xs font-semibold text-tinta hover:bg-[#F1EDE3]">Reset</a>
                @endif
            </div>
        </form>
    </section>

    <!-- Daftar toko mitra + modal tolak (satu modal dipakai semua baris) -->
    <div x-data="{
            rejectId: @js(old('reject_tenant_id')),
            rejectName: @js(old('reject_tenant_name')),
            rejectUrl: '{{ route('admin.tenants.reject', ['tenant' => '__ID__']) }}',
            openReject(id, name) { this.rejectId = id; this.rejectName = name; },
            closeReject() { this.rejectId = null; },
        }"
        x-on:keydown.escape.window="closeReject()">

        <section class="rounded-xl border border-[#E4DED0] bg-white overflow-hidden">
            <div class="px-5 py-4 border-b border-[#E4DED0] flex items-center justify-between">
                <h2 class="font-serif text-lg font-semibold">Daftar Toko Mitra</h2>
                <span class="text-xs text-gray-500">{{ $tenants->total() }} toko</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[900px] text-sm">
                    <thead class="bg-[#F1EDE3] text-left text-xs font-semibold text-gray-600">
                        <tr>
                            <th class="px-5 py-3">Toko</th>
                            <th class="px-3 py-3">Pemilik</th>
                            <th class="px-3 py-3">Kontak & Alamat</th>
                            <th class="px-3 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E4DED0]">
                        @forelse ($tenants as $tenant)
                            @php
                                $pemilik = $tenant->users->first();
                            @endphp
                            <tr>
                                <td class="px-5 py-3.5 align-top">
                                    <p class="font-semibold">{{ $tenant->nama_toko }}</p>
                                    <p class="text-xs text-gray-500">{{ $tenant->domain_slug }}</p>
                                    <p class="mt-1 text-xs text-gray-500">Mendaftar {{ $tenant->created_at?->format('d M Y H:i') }}</p>
                                </td>
                                <td class="px-3 py-3.5 align-top">
                                    @if ($pemilik)
                                        <p class="font-medium">{{ $pemilik->name }}</p>
                                        <p class="text-xs text-gray-500">{{ $pemilik->email }}</p>
                                    @else
                                        <span class="text-xs text-gray-400">-</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3.5 align-top max-w-xs">
                                    <p class="text-xs">{{ $tenant->kontak ?: '-' }}</p>
                                    <p class="mt-1 text-xs text-gray-500">{{ $tenant->alamat_gudang }}</p>
                                </td>
                                <td class="px-3 py-3.5 align-top">
                                    @if ($tenant->isActive())
                                        <span class="inline-block rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-semibold text-green-800">Aktif</span>
                                    @elseif ($tenant->isRejected())
                                        <span class="inline-block rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-semibold text-red-800">Ditolak</span>
                                    @else
                                        <span class="inline-block rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-900">Menunggu</span>
                                    @endif

                                    @if ($tenant->ditinjau_pada)
                                        <p class="mt-1 text-xs text-gray-500">
                                            Ditinjau {{ $tenant->ditinjau_pada->format('d M Y') }}
                                            @if ($tenant->reviewer) oleh {{ $tenant->reviewer->name }} @endif
                                        </p>
                                    @endif

                                    @if ($tenant->isRejected() && $tenant->catatan_penolakan)
                                        <p class="mt-1 text-xs text-red-800">Alasan: {{ $tenant->catatan_penolakan }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 align-top">
                                    <div class="flex items-center justify-end gap-2">
                                        @if (! $tenant->isActive())
                                            <form action="{{ route('admin.tenants.approve', $tenant) }}" method="POST"
                                                  onsubmit="return confirm('Setujui toko {{ addslashes($tenant->nama_toko) }} untuk tampil di platform?')">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="rounded-md bg-hijau px-3 py-1.5 text-xs font-semibold text-white hover:bg-hijau-tua">
                                                    {{ $tenant->isRejected() ? 'Setujui ulang' : 'Setujui' }}
                                                </button>
                                            </form>
                                        @endif

                                        @if ($tenant->isPending())
                                            <button type="button"
                                                    x-on:click="openReject({{ $tenant->id }}, @js($tenant->nama_toko))"
                                                    class="rounded-md border border-[#A9B5B2] px-3 py-1.5 text-xs font-semibold text-tinta hover:bg-[#F1EDE3]">
                                                Tolak
                                            </button>
                                        @endif

                                        @if ($tenant->isActive())
                                            <a href="{{ route('toko.katalog', $tenant->domain_slug) }}" class="text-xs font-semibold text-hijau hover:underline">Lihat toko</a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-10 text-center text-gray-500">
                                    @if ($statusFilter === 'menunggu' && $search === '')
                                        Tidak ada pendaftaran toko yang menunggu persetujuan.
                                    @else
                                        Belum ada toko yang cocok dengan filter ini.
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($tenants->hasPages())
                <div class="border-t border-[#E4DED0] px-5 py-3">
                    {{ $tenants->links() }}
                </div>
            @endif
        </section>

        <!-- Modal tolak pendaftaran -->
        <div x-show="rejectId" x-cloak class="fixed inset-0 z-50 grid place-items-center bg-black/40 p-4" x-on:click.self="closeReject()">
            <form method="POST" x-bind:action="rejectUrl.replace('__ID__', rejectId)"
                  class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl space-y-4">
                @csrf
                @method('PATCH')
                <input type="hidden" name="reject_tenant_id" x-bind:value="rejectId">
                <input type="hidden" name="reject_tenant_name" x-bind:value="rejectName">

                <div>
                    <h3 class="font-serif text-lg font-semibold">Tolak pendaftaran toko</h3>
                    <p class="mt-1 text-sm text-gray-600">
                        Toko <span class="font-semibold" x-text="rejectName"></span> tidak akan tampil di platform.
                        Alasan ini akan terlihat oleh pemilik toko.
                    </p>
                </div>

                <div>
                    <label for="alasan" class="block text-sm font-medium">Alasan penolakan</label>
                    <textarea id="alasan" name="alasan" rows="4" required maxlength="500"
                              class="mt-1 block w-full rounded-lg border border-[#A9B5B2] text-sm focus:border-hijau focus:ring-hijau"
                              placeholder="Contoh: Alamat gudang tidak lengkap, mohon daftar ulang dengan alamat yang valid.">{{ old('alasan') }}</textarea>
                    @if ($errors->reject->has('alasan'))
                        <p class="mt-2 text-sm text-red-700">{{ $errors->reject->first('alasan') }}</p>
                    @endif
                </div>

                <div class="flex justify-end gap-2">
                    <button type="button" x-on:click="closeReject()" class="rounded-lg border border-[#A9B5B2] px-4 py-2 text-sm font-semibold text-tinta hover:bg-[#F1EDE3]">Batal</button>
                    <button type="submit" class="rounded-lg bg-red-700 px-4 py-2 text-sm font-semibold text-white hover:bg-red-800">Tolak pendaftaran</button>
                </div>
            </form>
        </div>
    </div>
</x-dashboard-layout>
