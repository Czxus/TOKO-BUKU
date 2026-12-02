<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Services\PublicCatalogQuery;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Menyajikan PDF pratinjau (cuplikan) e-book secara inline. Hanya file_preview_pdf yang
 * pernah disajikan di sini; file_ebook_full tidak pernah disentuh (hanya setelah bayar).
 */
class BookPreviewController extends Controller
{
    public function __invoke(int $id, PublicCatalogQuery $katalog): StreamedResponse
    {
        // Aturan sama dengan katalog publik: buku aktif dan toko berstatus active.
        $book = $katalog->findPublic($id);

        abort_unless($book !== null && $book->hasPreview(), 404);

        $disk = Storage::disk(Book::PREVIEW_DISK);

        abort_unless($disk->exists($book->file_preview_pdf), 404);

        return $disk->response(
            $book->file_preview_pdf,
            Str::slug($book->judul).'-pratinjau.pdf',
            [
                'Content-Type' => 'application/pdf',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, max-age=300',
            ],
            'inline',
        );
    }
}
