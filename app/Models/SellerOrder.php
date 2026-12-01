<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SellerOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'tenant_id',
        'commission_scheme_id',
        'metode_pemenuhan',
        'kurir',
        'subtotal_buku',
        'ongkos_kirim',
        'komisi_rate_snapshot',
        'komisi_platform',
        'pendapatan_tenant',
        'nomor_resi',
        'status_pesanan',
    ];

    protected function casts(): array
    {
        return [
            'subtotal_buku' => 'integer',
            'ongkos_kirim' => 'integer',
            'komisi_rate_snapshot' => 'decimal:4',
            'komisi_platform' => 'integer',
            'pendapatan_tenant' => 'integer',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function commissionScheme(): BelongsTo
    {
        return $this->belongsTo(CommissionScheme::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SellerOrderItem::class);
    }
}