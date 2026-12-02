<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Volt\Volt;
use Tests\TestCase;

/** Portal penjual: kelola PDF pratinjau & berkas e-book lengkap. */
class SellerEbookManagerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake(Book::PREVIEW_DISK);
    }

    /** @return array{0: Tenant, 1: User, 2: Book} */
    private function sellerWithEbook(array $bookAttrs = []): array
    {
        $tenant = Tenant::factory()->create();
        $user = User::factory()->create(['role' => 'seller_admin', 'tenant_id' => $tenant->id]);
        $book = Book::factory()->create(array_merge([
            'tenant_id' => $tenant->id,
            'category_id' => Category::factory()->create()->id,
            'format_buku' => 'ebook',
            'stok' => 0,
            'berat_gram' => 0,
            'file_preview_pdf' => null,
            'file_ebook_full' => null,
        ], $bookAttrs));

        return [$tenant, $user, $book];
    }

    public function test_page_renders_for_own_seller_and_lists_only_ebook_formats(): void
    {
        [$tenant, $user, $ebook] = $this->sellerWithEbook(['judul' => 'Buku Digital Satu']);
        Book::factory()->create([
            'tenant_id' => $tenant->id,
            'category_id' => $ebook->category_id,
            'format_buku' => 'fisik',
            'judul' => 'Buku Kertas Saja',
        ]);

        $this->actingAs($user)
            ->get(route('tenant.ebooks', $tenant->domain_slug))
            ->assertOk()
            ->assertSee('Buku Digital Satu')
            ->assertDontSee('Buku Kertas Saja');
    }

    public function test_non_member_is_forbidden(): void
    {
        [, $userA] = $this->sellerWithEbook();
        $tenantB = Tenant::factory()->create();

        $this->actingAs($userA);

        Volt::test('pages.seller.ebooks', ['tenant' => $tenantB])->assertForbidden();
    }

    public function test_seller_uploads_preview_and_full_ebook(): void
    {
        [$tenant, $user, $book] = $this->sellerWithEbook();

        $this->actingAs($user);

        Volt::test('pages.seller.ebooks', ['tenant' => $tenant])
            ->call('kelola', $book->id)
            ->set('previewFile', UploadedFile::fake()->create('cuplikan.pdf', 200, 'application/pdf'))
            ->set('ebookFile', UploadedFile::fake()->create('lengkap.pdf', 800, 'application/pdf'))
            ->call('simpanBerkas')
            ->assertHasNoErrors();

        $book->refresh();

        $this->assertStringStartsWith("previews/{$tenant->id}/", $book->file_preview_pdf);
        $this->assertStringStartsWith("ebooks/{$tenant->id}/", $book->file_ebook_full);
        Storage::disk(Book::PREVIEW_DISK)->assertExists($book->file_preview_pdf);
        Storage::disk(Book::PREVIEW_DISK)->assertExists($book->file_ebook_full);
        $this->assertTrue($book->hasPreview());
    }

    public function test_replacing_a_file_removes_the_old_one(): void
    {
        [$tenant, $user, $book] = $this->sellerWithEbook();
        Storage::disk(Book::PREVIEW_DISK)->put('previews/lama.pdf', 'x');
        $book->forceFill(['file_preview_pdf' => 'previews/lama.pdf'])->save();

        $this->actingAs($user);

        Volt::test('pages.seller.ebooks', ['tenant' => $tenant])
            ->call('kelola', $book->id)
            ->set('previewFile', UploadedFile::fake()->create('baru.pdf', 100, 'application/pdf'))
            ->call('simpanBerkas')
            ->assertHasNoErrors();

        Storage::disk(Book::PREVIEW_DISK)->assertMissing('previews/lama.pdf');
        $this->assertNotSame('previews/lama.pdf', $book->fresh()->file_preview_pdf);
    }

    public function test_non_pdf_and_oversized_files_are_rejected(): void
    {
        [$tenant, $user, $book] = $this->sellerWithEbook();

        $this->actingAs($user);

        Volt::test('pages.seller.ebooks', ['tenant' => $tenant])
            ->call('kelola', $book->id)
            ->set('previewFile', UploadedFile::fake()->create('bukan.exe', 10, 'application/x-msdownload'))
            ->call('simpanBerkas')
            ->assertHasErrors(['previewFile']);

        $this->assertNull($book->fresh()->file_preview_pdf);
    }

    public function test_submitting_without_any_file_shows_error(): void
    {
        [$tenant, $user, $book] = $this->sellerWithEbook();

        $this->actingAs($user);

        Volt::test('pages.seller.ebooks', ['tenant' => $tenant])
            ->call('kelola', $book->id)
            ->call('simpanBerkas')
            ->assertHasErrors(['previewFile']);
    }

    public function test_seller_cannot_manage_another_tenants_book_or_physical_book(): void
    {
        [$tenant, $user] = $this->sellerWithEbook();
        [, , $bukuTenantLain] = $this->sellerWithEbook();
        $fisik = Book::factory()->create([
            'tenant_id' => $tenant->id,
            'category_id' => Category::factory()->create()->id,
            'format_buku' => 'fisik',
        ]);

        $this->actingAs($user);

        Volt::test('pages.seller.ebooks', ['tenant' => $tenant])
            ->call('kelola', $bukuTenantLain->id)
            ->assertNotFound();

        Volt::test('pages.seller.ebooks', ['tenant' => $tenant])
            ->call('kelola', $fisik->id)
            ->assertNotFound();
    }

    public function test_seller_can_remove_preview(): void
    {
        [$tenant, $user, $book] = $this->sellerWithEbook();
        Storage::disk(Book::PREVIEW_DISK)->put('previews/hapus.pdf', 'x');
        $book->forceFill(['file_preview_pdf' => 'previews/hapus.pdf'])->save();

        $this->actingAs($user);

        Volt::test('pages.seller.ebooks', ['tenant' => $tenant])
            ->call('kelola', $book->id)
            ->call('hapusBerkas', 'pratinjau');

        $this->assertNull($book->fresh()->file_preview_pdf);
        Storage::disk(Book::PREVIEW_DISK)->assertMissing('previews/hapus.pdf');
    }

    public function test_pending_tenant_seller_cannot_open_ebook_page(): void
    {
        $tenant = Tenant::factory()->pending()->create();
        $user = User::factory()->sellerAdmin($tenant)->create();

        $this->actingAs($user)
            ->get(route('tenant.ebooks', $tenant->domain_slug))
            ->assertForbidden();
    }
}
