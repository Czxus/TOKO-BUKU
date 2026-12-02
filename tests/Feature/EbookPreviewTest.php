<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Volt\Volt;
use Tests\TestCase;

/** Pratinjau e-book: halaman pembaca, penyaji PDF cuplikan, dan tombol di katalog. */
class EbookPreviewTest extends TestCase
{
    use RefreshDatabase;

    private function ebook(array $attrs = [], string $statusToko = 'active'): Book
    {
        $tenant = Tenant::factory()->create(['status' => $statusToko]);

        return Book::factory()->ebook()->create(array_merge([
            'tenant_id' => $tenant->id,
            'category_id' => Category::factory()->create()->id,
            'judul' => 'Kumpulan Cerita Senja',
        ], $attrs));
    }

    private function simpanPdf(string $path, string $isi = '%PDF-1.4 CUPLIKAN'): void
    {
        Storage::fake(Book::PREVIEW_DISK);
        Storage::disk(Book::PREVIEW_DISK)->put($path, $isi);
    }

    public function test_preview_file_is_served_inline_as_pdf(): void
    {
        $this->simpanPdf('previews/contoh.pdf');
        $book = $this->ebook();

        $response = $this->get(route('buku.pratinjau.berkas', $book->id));

        $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('inline', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('CUPLIKAN', $response->streamedContent());
    }

    public function test_full_ebook_file_is_never_served(): void
    {
        $this->simpanPdf('previews/contoh.pdf');
        Storage::disk(Book::PREVIEW_DISK)->put('ebooks/contoh.pdf', '%PDF-1.4 ISI-LENGKAP');
        $book = $this->ebook();

        $isi = $this->get(route('buku.pratinjau.berkas', $book->id))->streamedContent();

        $this->assertStringNotContainsString('ISI-LENGKAP', $isi);
    }

    public function test_preview_is_hidden_for_ineligible_books(): void
    {
        $this->simpanPdf('previews/contoh.pdf');

        $fisik = $this->ebook(['format_buku' => 'fisik']);
        $nonaktif = $this->ebook(['is_active' => false]);
        $tokoSuspended = $this->ebook([], 'suspended');
        $tanpaBerkas = $this->ebook(['file_preview_pdf' => null]);
        $berkasHilang = $this->ebook(['file_preview_pdf' => 'previews/tidak-ada.pdf']);

        foreach ([$fisik, $nonaktif, $tokoSuspended, $tanpaBerkas, $berkasHilang] as $book) {
            $this->get(route('buku.pratinjau.berkas', $book->id))->assertNotFound();
        }

        foreach ([$fisik, $nonaktif, $tokoSuspended, $tanpaBerkas] as $book) {
            $this->get(route('buku.pratinjau', $book->id))->assertNotFound();
        }
    }

    public function test_non_numeric_id_is_not_found(): void
    {
        $this->get('/buku/abc/pratinjau')->assertNotFound();
        $this->get('/buku/abc/pratinjau/berkas')->assertNotFound();
    }

    public function test_preview_page_shows_book_and_embedded_reader(): void
    {
        $this->simpanPdf('previews/contoh.pdf');
        $book = $this->ebook();

        $this->get(route('buku.pratinjau', $book->id))
            ->assertOk()
            ->assertSee('Kumpulan Cerita Senja')
            ->assertSee('Pratinjau e-book')
            ->assertSee(route('buku.pratinjau.berkas', $book->id), false)
            ->assertSee('Tambah ke keranjang');
    }

    public function test_preview_page_handles_missing_file_gracefully(): void
    {
        Storage::fake(Book::PREVIEW_DISK);
        $book = $this->ebook();

        $this->get(route('buku.pratinjau', $book->id))
            ->assertOk()
            ->assertSee('Berkas pratinjau belum tersedia')
            ->assertDontSee('Buka di tab baru');
    }

    public function test_guest_is_sent_to_login_when_adding_to_cart_from_preview(): void
    {
        $this->simpanPdf('previews/contoh.pdf');
        $book = $this->ebook();

        Volt::test('pages.catalog.preview', ['id' => $book->id])
            ->call('tambah')
            ->assertRedirect(route('login'));
    }

    public function test_catalog_shows_preview_button_only_for_books_with_preview(): void
    {
        $tenant = Tenant::factory()->create(['status' => 'active']);
        $kategori = Category::factory()->create();

        Book::factory()->create([
            'tenant_id' => $tenant->id, 'category_id' => $kategori->id, 'judul' => 'Buku Cetak Saja',
        ]);

        $this->get(route('katalog'))
            ->assertOk()
            ->assertSee('Buku Cetak Saja')
            ->assertDontSee('Pratinjau e-book');

        $ebook = Book::factory()->ebook()->create([
            'tenant_id' => $tenant->id, 'category_id' => $kategori->id, 'judul' => 'Buku Digital',
        ]);

        $this->get(route('katalog'))
            ->assertOk()
            ->assertSee('Pratinjau e-book')
            ->assertSee(route('buku.pratinjau', $ebook->id), false);
    }
}
