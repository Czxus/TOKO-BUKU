<?php

use App\Models\Book;
use App\Modules\Ordering\Exceptions\CartException;
use App\Modules\Ordering\Services\CartService;
use App\Services\PublicCatalogQuery;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.katalog')] class extends Component
{
    // Hanya ID yang disimpan: model Book memakai TenantScope sehingga tidak aman di-hydrate ulang.
    public int $bookId;

    public ?string $pesan = null;

    public string $pesanTipe = 'ok';

    public function mount(int $id): void
    {
        $book = app(PublicCatalogQuery::class)->findPublic($id);

        abort_unless($book !== null && $book->hasPreview(), 404);

        $this->bookId = $book->id;
    }

    public function tambah(): void
    {
        $user = auth()->user();

        if (! $user) {
            $this->redirect(route('login'), navigate: true);

            return;
        }

        if (! $user->isPembeli()) {
            $this->notif('Hanya akun pembeli yang dapat berbelanja.', 'err');

            return;
        }

        try {
            $book = app(CartService::class)->add($user, $this->bookId, 1);
        } catch (CartException $e) {
            $this->notif($e->getMessage(), 'err');

            return;
        }

        $this->dispatch('cart-updated');
        $this->notif('“'.$book->judul.'” ditambahkan ke keranjang.', 'ok');
    }

    private function notif(string $teks, string $tipe): void
    {
        $this->pesan = $teks;
        $this->pesanTipe = $tipe;
    }

    public function with(): array
    {
        $book = app(PublicCatalogQuery::class)->findPublic($this->bookId);

        // Buku bisa dinonaktifkan penjual saat halaman masih terbuka.
        abort_unless($book !== null && $book->hasPreview(), 404);

        $book->load(['tenant:id,nama_toko,domain_slug', 'category:id,nama_kategori']);

        return [
            'book' => $book,
            'adaBerkas' => Storage::disk(Book::PREVIEW_DISK)->exists($book->file_preview_pdf),
        ];
    }
}; ?>

@php
    $labelFormat = ['ebook' => 'E-book', 'keduanya' => 'Fisik + e-book'];
    $habis = $book->format_buku === 'fisik' && (int) $book->stok <= 0;
    $urlBerkas = route('buku.pratinjau.berkas', $book->id);
@endphp

<div class="space-y-6">
    <a href="{{ route('katalog') }}" wire:navigate class="text-sm font-medium text-hijau hover:underline">← Kembali ke katalog</a>

    @if ($pesan)
        <div class="rounded-lg px-4 py-3 text-sm font-medium {{ $pesanTipe === 'ok' ? 'bg-green-100 text-green-900' : 'bg-amber-100 text-amber-900' }}" role="status">
            {{ $pesan }}
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-[320px_1fr]">
        <!-- Info buku -->
        <aside class="space-y-4">
            <div class="relative aspect-[3/4] max-w-[260px] overflow-hidden rounded-xl border border-[#E4DED0] bg-[#E4EEE9] grid place-items-center">
                @if ($book->foto_sampul)
                    <img src="{{ asset('storage/'.$book->foto_sampul) }}" alt="Sampul {{ $book->judul }}" class="h-full w-full object-cover">
                @else
                    <span class="font-serif text-6xl font-bold text-hijau/40" aria-hidden="true">{{ mb_strtoupper(mb_substr($book->judul, 0, 1)) }}</span>
                @endif
                <span class="absolute left-2 top-2 rounded-full bg-white/90 px-2.5 py-1 text-xs font-semibold text-hijau">{{ $labelFormat[$book->format_buku] ?? $book->format_buku }}</span>
            </div>

            <div class="space-y-1">
                <h1 class="font-serif text-2xl font-semibold leading-snug">{{ $book->judul }}</h1>
                <p class="text-sm text-gray-600">{{ $book->penulis }}</p>
                <p class="text-xs text-gray-600">{{ $book->penerbit }}@if ($book->tahun_terbit) · {{ $book->tahun_terbit }}@endif</p>
                <p class="text-xs text-gray-600">ISBN {{ $book->isbn }}</p>
                @if ($book->category)
                    <p class="text-xs text-gray-600">Kategori: {{ $book->category->nama_kategori }}</p>
                @endif
                <a href="{{ route('toko.katalog', $book->tenant->domain_slug) }}" wire:navigate class="text-xs font-medium text-hijau hover:underline">{{ $book->tenant->nama_toko }}</a>
            </div>

            <p class="text-xl font-semibold">Rp {{ number_format($book->harga, 0, ',', '.') }}</p>

            <button type="button" wire:click="tambah" wire:loading.attr="disabled" @disabled($habis)
                    class="inline-flex h-11 w-full items-center justify-center rounded-lg text-sm font-semibold {{ $habis ? 'bg-stone-200 text-stone-500 cursor-not-allowed' : 'bg-hijau text-white hover:bg-hijau-tua' }}">
                {{ $habis ? 'Stok habis' : 'Tambah ke keranjang' }}
            </button>

            @if ($book->deskripsi)
                <p class="text-sm leading-relaxed text-gray-700">{{ $book->deskripsi }}</p>
            @endif
        </aside>

        <!-- Pembaca pratinjau -->
        <section class="space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="font-serif text-xl font-semibold">Pratinjau e-book</h2>
                @if ($adaBerkas)
                    <a href="{{ $urlBerkas }}" target="_blank" rel="noopener"
                       class="inline-flex h-10 items-center rounded-lg border border-hijau px-3 text-sm font-semibold text-hijau hover:bg-[#E4EEE9]">
                        Buka di tab baru
                    </a>
                @endif
            </div>

            @if ($adaBerkas)
                <iframe src="{{ $urlBerkas }}#toolbar=0&navpanes=0" title="Pratinjau e-book {{ $book->judul }}"
                        class="h-[70vh] w-full rounded-xl border border-[#E4DED0] bg-white"></iframe>
                <p class="text-xs text-gray-600">
                    Ini hanya cuplikan. Versi lengkap dapat dibaca setelah pembelian.
                    Jika pratinjau tidak tampil di perangkatmu, gunakan tombol “Buka di tab baru”.
                </p>
            @else
                <div class="rounded-xl border border-[#E4DED0] bg-white px-6 py-12 text-center space-y-2">
                    <p class="font-serif text-lg font-semibold">Berkas pratinjau belum tersedia</p>
                    <p class="text-sm text-gray-600">Penjual belum mengunggah cuplikan untuk buku ini.</p>
                </div>
            @endif
        </section>
    </div>
</div>
