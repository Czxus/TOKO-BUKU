<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SellerOrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'seller_order_id',
        'tenant_id',
        'book_id',
        'judul_snapshot',
        'jumlah',
        'harga_satuan',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
            'harga_satuan' => 'integer',
        ];
    }

    public function lineTotal(): int
    {
        return $this->jumlah * $this->harga_satuan;
    }

    public function sellerOrder(): BelongsTo
    {
        return $this->belongsTo(SellerOrder::class);
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }
}