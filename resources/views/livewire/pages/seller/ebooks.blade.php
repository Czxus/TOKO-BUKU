<?php

use App\Models\Book;
use App\Models\Tenant;
use App\Services\AuditLogger;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

/**
 * Portal penjual: kelola PDF pratinjau (cuplikan publik) dan berkas e-book lengkap.
 * Kedua berkas disimpan di disk privat (Book::PREVIEW_DISK) dengan nama acak per tenant;
 * pratinjau disajikan lewat BookPreviewController, e-book lengkap tidak pernah disajikan di sini.
 * tenantId dikunci dan keanggotaan seller diverifikasi ulang di setiap request (booted()).
 */
new #[Layout('components.dashboard-layout'), Title('Pratinjau & E-book')] class extends Component
{
    use WithFileUploads, WithPagination;

    #[Locked]
    public int $tenantId = 0;

    #[Locked]
    public ?int $kelolaId = null;

    /** @var \Livewire\Features\SupportFileUploads\TemporaryUploadedFile|null */
    public $previewFile = null;

    /** @var \Livewire\Features\SupportFileUploads\TemporaryUploadedFile|null */
    public $ebookFile = null;

    public string $cari = '';
    public string $filterStatus = 'semua'; // semua | tanpa-pratinjau | tanpa-ebook
    public ?string $pesan = null;
    public string $pesanTipe = 'ok';

    public function mount(Tenant $tenant): void
    {
        $this->tenantId = $tenant->id;
        $this->guard();
    }

    public function booted(): void
    {
        if ($this->tenantId !== 0) {
            $this->guard();
        }
    }

    private function guard(): void
    {
        /** @var \App\Models\User|null $user */
        $user = Auth::user();
        abort_unless(
            $user !== null && $user->isSellerAdmin() && (int) $user->tenant_id === $this->tenantId,
            403
        );

        $tenant = Tenant::query()->findOrFail($this->tenantId);
        abort_unless($tenant->isActive(), 403);

        app(TenantContext::class)->set($tenant);
    }

    public function updatingCari(): void
    {
        $this->resetPage();
    }

    public function updatingFilterStatus(): void
    {
        $this->resetPage();
    }

    /** Buku milik tenant ini dengan format e-book / keduanya; selain itu 404. */
    private function ownedEbook(int $bookId): Book
    {
        $book = Book::query()->findOrFail($bookId);
        Gate::authorize('update', $book);
        abort_unless(in_array($book->format_buku, ['ebook', 'keduanya'], true), 404);

        return $book;
    }

    public function kelola(int $bookId): void
    {
        $this->kelolaId = $this->ownedEbook($bookId)->id;
        $this->reset(['previewFile', 'ebookFile']);
        $this->resetValidation();
    }

    public function tutup(): void
    {
        $this->kelolaId = null;
        $this->reset(['previewFile', 'ebookFile']);
        $this->resetValidation();
    }

    public function simpanBerkas(): void
    {
        $book = $this->ownedEbook((int) $this->kelolaId);

        $this->validate([
            'previewFile' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
            'ebookFile' => ['nullable', 'file', 'mimes:pdf', 'max:12288'],
        ], [
            'previewFile.mimes' => 'Pratinjau harus berupa berkas PDF.',
            'previewFile.max' => 'Pratinjau maksimal 5 MB.',
            'ebookFile.mimes' => 'E-book harus berupa berkas PDF.',
            'ebookFile.max' => 'E-book maksimal 12 MB.',
        ]);

        if ($this->previewFile === null && $this->ebookFile === null) {
            $this->addError('previewFile', 'Pilih minimal satu berkas PDF untuk diunggah.');

            return;
        }

        $disk = Book::PREVIEW_DISK;
        $baru = [];
        $lama = [];
        $updates = [];

        if ($this->previewFile !== null) {
            $path = $this->previewFile->storeAs("previews/{$this->tenantId}", Str::uuid().'.pdf', $disk);
            $baru[] = $path;
            $lama['file_preview_pdf'] = $book->file_preview_pdf;
            $updates['file_preview_pdf'] = $path;
        }

        if ($this->ebookFile !== null) {
            $path = $this->ebookFile->storeAs("ebooks/{$this->tenantId}", Str::uuid().'.pdf', $disk);
            $baru[] = $path;
            $lama['file_ebook_full'] = $book->file_ebook_full;
            $updates['file_ebook_full'] = $path;
        }

        $before = ['pratinjau' => filled($book->file_preview_pdf), 'ebook' => filled($book->file_ebook_full)];

        try {
            DB::transaction(function () use ($book, $updates, $before): void {
                $book->update($updates);

                app(AuditLogger::class)->record('book', $book->id, 'ebook_files_updated', $before, [
                    'pratinjau' => filled($book->file_preview_pdf),
                    'ebook' => filled($book->file_ebook_full),
                ], $this->tenantId);
            });
        } catch (\Throwable $e) {
            foreach ($baru as $path) {
                Storage::disk($disk)->delete($path);
            }
            throw $e;
        }

        // Berkas lama dihapus hanya setelah pengganti berhasil tersimpan.
        foreach ($lama as $kolom => $pathLama) {
            $this->hapusBerkasJikaTakDipakai($pathLama, $kolom, $book->id);
        }

        $this->reset(['previewFile', 'ebookFile']);
        $this->notif("Berkas “{$book->judul}” disimpan.");
    }

    /** @param  'pratinjau'|'ebook'  $jenis */
    public function hapusBerkas(string $jenis): void
    {
        abort_unless(in_array($jenis, ['pratinjau', 'ebook'], true), 422);

        $book = $this->ownedEbook((int) $this->kelolaId);
        $kolom = $jenis === 'pratinjau' ? 'file_preview_pdf' : 'file_ebook_full';
        $pathLama = $book->{$kolom};

        DB::transaction(function () use ($book, $kolom, $jenis): void {
            $book->update([$kolom => null]);

            app(AuditLogger::class)->record('book', $book->id, 'ebook_file_removed', null, ['jenis' => $jenis], $this->tenantId);
        });

        $this->hapusBerkasJikaTakDipakai($pathLama, $kolom, $book->id);
        $this->notif($jenis === 'pratinjau' ? 'Pratinjau dihapus.' : 'Berkas e-book dihapus.');
    }

    /** Berkas contoh bisa dipakai bersama oleh beberapa buku (data demo): hapus hanya bila tak dirujuk lagi. */
    private function hapusBerkasJikaTakDipakai(?string $path, string $kolom, int $exceptBookId): void
    {
        if (blank($path)) {
            return;
        }

        $masihDipakai = Book::withoutGlobalScopes()
            ->where($kolom, $path)
            ->where('id', '!=', $exceptBookId)
            ->exists();

        if (! $masihDipakai) {
            Storage::disk(Book::PREVIEW_DISK)->delete($path);
        }
    }

    private function notif(string $teks, string $tipe = 'ok'): void
    {
        $this->pesan = $teks;
        $this->pesanTipe = $tipe;
    }

    public function with(): array
    {
        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $this->cari).'%';

        $dasar = fn () => Book::query()->whereIn('format_buku', ['ebook', 'keduanya']);

        return [
            'books' => $dasar()
                ->when($this->cari !== '', fn ($q) => $q->where(fn ($w) => $w
                    ->where('judul', 'like', $like)
                    ->orWhere('penulis', 'like', $like)
                    ->orWhere('isbn', 'like', $like)))
                ->when($this->filterStatus === 'tanpa-pratinjau', fn ($q) => $q->where(fn ($w) => $w
                    ->whereNull('file_preview_pdf')->orWhere('file_preview_pdf', '')))
                ->when($this->filterStatus === 'tanpa-ebook', fn ($q) => $q->where(fn ($w) => $w
                    ->whereNull('file_ebook_full')->orWhere('file_ebook_full', '')))
                ->orderBy('judul')
                ->paginate(15),
            'totalEbook' => $dasar()->count(),
            'tanpaPratinjau' => $dasar()->where(fn ($w) => $w->whereNull('file_preview_pdf')->orWhere('file_preview_pdf', ''))->count(),
            'tanpaEbook' => $dasar()->where(fn ($w) => $w->whereNull('file_ebook_full')->orWhere('file_ebook_full', ''))->count(),
            'bukuDikelola' => $this->kelolaId ? Book::query()->find($this->kelolaId) : null,
        ];
    }
}; ?>

<div class="space-y-6">
    @if ($pesan)
        <div role="status" class="rounded-lg px-4 py-3 text-sm font-medium {{ $pesanTipe === 'ok' ? 'bg-green-100 text-green-900' : 'bg-amber-100 text-amber-900' }}">{{ $pesan }}</div>
    @endif

    <!-- Ringkasan -->
    <section class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-[#E4DED0] bg-white px-5 py-4">
            <p class="text-sm font-medium text-gray-600">Buku e-book</p>
            <p class="mt-2 font-serif text-2xl font-semibold text-hijau">{{ $totalEbook }}</p>
            <p class="mt-1 text-xs text-gray-600">Format e-book atau keduanya</p>
        </div>
        <div class="rounded-xl border border-[#E4DED0] bg-white px-5 py-4">
            <p class="text-sm font-medium text-gray-600">Belum ada pratinjau</p>
            <p class="mt-2 font-serif text-2xl font-semibold text-amber-800">{{ $tanpaPratinjau }}</p>
            <p class="mt-1 text-xs text-gray-600">Pembeli belum bisa mencicipi isi buku</p>
        </div>
        <div class="rounded-xl border border-[#E4DED0] bg-white px-5 py-4">
            <p class="text-sm font-medium text-gray-600">Belum ada berkas e-book</p>
            <p class="mt-2 font-serif text-2xl font-semibold text-red-800">{{ $tanpaEbook }}</p>
            <p class="mt-1 text-xs text-gray-600">Pembeli tidak akan menerima berkas</p>
        </div>
    </section>

    <!-- Panel unggah untuk satu buku -->
    @if ($bukuDikelola)
        <section class="rounded-xl border border-[#E4DED0] bg-white p-5" wire:key="panel-{{ $bukuDikelola->id }}">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="font-serif text-lg font-semibold">Berkas: {{ $bukuDikelola->judul }}</h2>
                    <p class="text-xs text-gray-600">{{ $bukuDikelola->penulis }} · ISBN {{ $bukuDikelola->isbn }}</p>
                </div>
                <button type="button" wire:click="tutup" class="rounded-lg border border-[#A9B5B2] px-3 py-2 text-xs font-semibold hover:bg-[#F1EDE3]">Tutup</button>
            </div>

            <div class="mt-4 grid grid-cols-1 gap-5 md:grid-cols-2">
                <div>
                    <label for="previewFile" class="text-sm font-medium">PDF pratinjau (cuplikan publik, maks 5 MB)</label>
                    <p class="text-xs text-gray-600">
                        Status:
                        @if (filled($bukuDikelola->file_preview_pdf))
                            <span class="font-semibold text-green-800">sudah ada</span>
                            · <button type="button" wire:click="hapusBerkas('pratinjau')" wire:confirm="Hapus PDF pratinjau?" class="font-semibold text-red-700 hover:underline">Hapus</button>
                        @else
                            <span class="font-semibold text-amber-800">belum ada</span>
                        @endif
                    </p>
                    <input id="previewFile" type="file" wire:model="previewFile" accept="application/pdf" class="mt-2 block w-full text-sm">
                    @error('previewFile') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="ebookFile" class="text-sm font-medium">Berkas e-book lengkap (hanya untuk pembeli, maks 12 MB)</label>
                    <p class="text-xs text-gray-600">
                        Status:
                        @if (filled($bukuDikelola->file_ebook_full))
                            <span class="font-semibold text-green-800">sudah ada</span>
                            · <button type="button" wire:click="hapusBerkas('ebook')" wire:confirm="Hapus berkas e-book lengkap?" class="font-semibold text-red-700 hover:underline">Hapus</button>
                        @else
                            <span class="font-semibold text-red-800">belum ada</span>
                        @endif
                    </p>
                    <input id="ebookFile" type="file" wire:model="ebookFile" accept="application/pdf" class="mt-2 block w-full text-sm">
                    @error('ebookFile') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="mt-5 flex items-center gap-3">
                <button type="button" wire:click="simpanBerkas" wire:loading.attr="disabled" wire:target="simpanBerkas,previewFile,ebookFile"
                        class="rounded-lg bg-hijau px-5 py-2.5 text-sm font-semibold text-white hover:bg-hijau-tua disabled:opacity-60">
                    Simpan berkas
                </button>
                <span wire:loading wire:target="previewFile,ebookFile,simpanBerkas" class="text-xs text-gray-600">Memproses berkas…</span>
            </div>
            <p class="mt-3 text-xs text-gray-500">Mengunggah berkas baru akan menggantikan berkas lama. Tersedia hanya PDF.</p>
        </section>
    @endif

    <!-- Daftar buku e-book -->
    <section class="rounded-xl border border-[#E4DED0] bg-white overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E4DED0] px-5 py-4">
            <h2 class="font-serif text-lg font-semibold">Daftar e-book</h2>
            <div class="flex flex-wrap items-center gap-2">
                <input type="search" wire:model.live.debounce.300ms="cari" placeholder="Cari judul, penulis, atau ISBN…"
                       class="h-10 w-64 rounded-lg border-[#E4DED0] text-sm" aria-label="Cari e-book">
                <select wire:model.live="filterStatus" class="h-10 rounded-lg border-[#E4DED0] text-sm" aria-label="Filter status berkas">
                    <option value="semua">Semua status</option>
                    <option value="tanpa-pratinjau">Belum ada pratinjau</option>
                    <option value="tanpa-ebook">Belum ada e-book</option>
                </select>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-sm">
                <thead class="bg-[#F1EDE3] text-left text-xs font-semibold text-gray-600">
                    <tr>
                        <th class="px-5 py-3">Buku</th>
                        <th class="px-3 py-3">Format</th>
                        <th class="px-3 py-3">Pratinjau</th>
                        <th class="px-3 py-3">E-book lengkap</th>
                        <th class="px-5 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E4DED0]">
                    @forelse ($books as $b)
                        <tr wire:key="ebook-{{ $b->id }}">
                            <td class="px-5 py-3">
                                <p class="font-semibold">{{ $b->judul }}</p>
                                <p class="text-xs text-gray-600">{{ $b->penulis }} · ISBN {{ $b->isbn }}</p>
                            </td>
                            <td class="px-3 py-3">{{ $b->format_buku === 'ebook' ? 'E-book' : 'Fisik + E-book' }}</td>
                            <td class="px-3 py-3">
                                @if (filled($b->file_preview_pdf))
                                    <span class="inline-block rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-semibold text-green-800">Ada</span>
                                    <a href="{{ route('buku.pratinjau', $b->id) }}" target="_blank" rel="noopener" class="ml-1 text-xs font-semibold text-hijau hover:underline">Lihat</a>
                                @else
                                    <span class="inline-block rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-900">Belum</span>
                                @endif
                            </td>
                            <td class="px-3 py-3">
                                @if (filled($b->file_ebook_full))
                                    <span class="inline-block rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-semibold text-green-800">Ada</span>
                                @else
                                    <span class="inline-block rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-semibold text-red-800">Belum</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right">
                                <button type="button" wire:click="kelola({{ $b->id }})"
                                        class="rounded-md bg-hijau px-3 py-1.5 text-xs font-semibold text-white hover:bg-hijau-tua">
                                    Kelola berkas
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-gray-500">
                                Belum ada buku berformat e-book. Tambahkan di menu Buku &amp; Stok dengan format “E-book” atau “Keduanya”.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($books->hasPages())
            <div class="border-t border-[#E4DED0] px-5 py-3">{{ $books->links() }}</div>
        @endif
    </section>
</div>
