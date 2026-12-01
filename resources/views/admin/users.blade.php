<x-dashboard-layout title="Pengguna" subtitle="Daftar admin seller terdaftar dan otomatis menampilkan seller baru yang mendaftar">
    <!-- Kartu Ringkasan Pengguna / Seller Admin -->
    <section class="grid grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="rounded-xl border border-[#E4DED0] bg-white px-5 py-4">
            <p class="text-sm font-medium text-gray-600">Admin Seller Terdaftar</p>
            <p class="mt-2 font-serif text-2xl xl:text-3xl font-semibold text-hijau">{{ $totalSellerAdmin }}</p>
            <p class="mt-1 text-xs text-gray-600">Otomatis bertambah saat ada seller baru</p>
        </div>
        <div class="rounded-xl border border-[#E4DED0] bg-white px-5 py-4">
            <p class="text-sm font-medium text-gray-600">Toko Seller Aktif</p>
            <p class="mt-2 font-serif text-2xl xl:text-3xl font-semibold">{{ $sellerAktif }}</p>
            <p class="mt-1 text-xs text-gray-600">Berstatus active</p>
        </div>
        <div class="rounded-xl border border-[#E4DED0] bg-white px-5 py-4">
            <p class="text-sm font-medium text-gray-600">Menunggu / Nonaktif</p>
            <p class="mt-2 font-serif text-2xl xl:text-3xl font-semibold text-amber-800">{{ $sellerMenunggu }}</p>
            <p class="mt-1 text-xs text-gray-600">Toko belum aktif</p>
        </div>
        <div class="rounded-xl border border-[#E4DED0] bg-white px-5 py-4">
            <p class="text-sm font-medium text-gray-600">Total Akun di Platform</p>
            <p class="mt-2 font-serif text-2xl xl:text-3xl font-semibold">{{ $totalSemuaUser }}</p>
            <p class="mt-1 text-xs text-gray-600">Seluruh pengguna terdaftar</p>
        </div>
    </section>

    <!-- Filter Cakupan & Pencarian -->
    <section class="rounded-xl border border-[#E4DED0] bg-white p-4">
        <form method="GET" action="{{ route('admin.users') }}" class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.users', ['scope' => 'sellers', 'q' => $search]) }}"
                   class="rounded-lg px-3.5 py-2 text-xs font-semibold {{ ($roleScope ?? 'sellers') === 'sellers' ? 'bg-hijau text-white' : 'border border-[#E4DED0] bg-white text-gray-700 hover:bg-[#F1EDE3]' }}">
                    Admin Seller ({{ $totalSellerAdmin }})
                </a>
                <a href="{{ route('admin.users', ['scope' => 'all', 'q' => $search]) }}"
                   class="rounded-lg px-3.5 py-2 text-xs font-semibold {{ ($roleScope ?? 'sellers') === 'all' ? 'bg-hijau text-white' : 'border border-[#E4DED0] bg-white text-gray-700 hover:bg-[#F1EDE3]' }}">
                    Semua Pengguna ({{ $totalSemuaUser }})
                </a>
            </div>

            <div class="flex items-center gap-2">
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama, email, atau toko..."
                       class="w-64 rounded-lg border border-[#E4DED0] bg-white px-3 py-2 text-sm">
                <button type="submit" class="rounded-lg bg-hijau px-4 py-2 text-xs font-semibold text-white hover:bg-hijau-tua">
                    Cari
                </button>
                @if ($search !== '')
                    <a href="{{ route('admin.users', ['scope' => $roleScope]) }}" class="rounded-lg border border-[#A9B5B2] px-3 py-2 text-xs font-semibold text-tinta hover:bg-[#F1EDE3]">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </section>

    <!-- Tabel Daftar Pengguna / Admin Seller -->
    <section class="rounded-xl border border-[#E4DED0] bg-white overflow-hidden">
        <div class="px-5 py-4 border-b border-[#E4DED0] flex items-center justify-between">
            <h2 class="font-serif text-lg font-semibold">
                {{ ($roleScope ?? 'sellers') === 'sellers' ? 'Daftar Admin Seller Terdaftar' : 'Daftar Seluruh Pengguna' }}
            </h2>
            <span class="text-xs text-gray-500">Menampilkan {{ $users->count() }} akun</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[780px] text-sm">
                <thead class="bg-[#F1EDE3] text-left text-xs font-semibold text-gray-600">
                    <tr>
                        <th class="px-5 py-3">Nama & Email</th>
                        <th class="px-3 py-3">Peran</th>
                        <th class="px-3 py-3">Toko (Tenant)</th>
                        <th class="px-3 py-3">Status Toko</th>
                        <th class="px-5 py-3">Terdaftar</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E4DED0]">
                    @forelse ($users as $u)
                        @php
                            $isSeller = $u->isSellerAdmin() || !empty($u->tenant_id) || $u->tenant !== null;
                            $labelPeran = $u->isAdminPlatform() ? 'Admin Platform' : ($isSeller ? 'Admin Seller' : 'Pembeli');
                            $statusToko = $u->tenant?->status;
                        @endphp
                        <tr>
                            <td class="px-5 py-3.5">
                                <p class="font-semibold">{{ $u->name }}</p>
                                <p class="text-xs text-gray-500">{{ $u->email }}</p>
                            </td>
                            <td class="px-3 py-3.5">
                                <span class="inline-block rounded-full px-2.5 py-1 text-xs font-semibold {{ $isSeller ? 'bg-hijau/15 text-hijau' : ($u->isAdminPlatform() ? 'bg-amber-100 text-amber-900' : 'bg-stone-100 text-gray-700') }}">
                                    {{ $labelPeran }}
                                </span>
                            </td>
                            <td class="px-3 py-3.5">
                                @if ($u->tenant)
                                    <p class="font-medium">{{ $u->tenant->nama_toko }}</p>
                                    <p class="text-xs text-gray-500">{{ $u->tenant->domain_slug ?? '-' }}</p>
                                @else
                                    <span class="text-xs text-gray-400">-</span>
                                @endif
                            </td>
                            <td class="px-3 py-3.5">
                                @if ($u->tenant)
                                    @if ($statusToko === 'active')
                                        <span class="inline-block rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-semibold text-green-800">Active</span>
                                    @else
                                        <span class="inline-block rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-900">{{ ucfirst((string) ($statusToko ?? 'pending')) }}</span>
                                    @endif
                                @else
                                    <span class="text-xs text-gray-400">-</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-xs text-gray-600">
                                {{ $u->created_at?->format('d M Y') ?? '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-gray-500">
                                Belum ada data pengguna yang cocok.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-dashboard-layout>