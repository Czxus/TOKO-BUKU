<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Scopes\TenantScope;
use App\Models\SellerOrder;
use App\Models\SellerOrderItem;
use App\Modules\Ordering\Services\CartService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Services\CommissionService;

class PaymentController extends Controller
{
    public function show(Payment $payment)
    {
        $payment->load(['order.sellerOrders.items', 'order.sellerOrders.tenant']);
        return view('payments.show', compact('payment'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'payment_method' => 'required|in:qris,bank_transfer',
        ]);

        $user = Auth::user();
        $cartService = app(CartService::class);
        $cartView = $cartService->view($user);

        if ($cartView->isEmpty() || $cartView->hasBlockingIssues) {
            return redirect()->route('keranjang')->with('error', 'Keranjang kosong atau memiliki item bermasalah.');
        }

        $payment = DB::transaction(function () use ($request, $user, $cartView) {
            $now = Carbon::now();
            $batasPembayaran = $now->copy()->addMinutes(30);

            $order = Order::create([
                'user_id' => $user->id,
                'nomor_nota' => 'INV-' . $now->format('md') . '-' . strtoupper(substr(uniqid(), -4)),
                'checkout_key' => bin2hex(random_bytes(16)),
                'biaya_layanan' => $cartView->serviceFeeAmount ?? 0,
                'total_tagihan' => $cartView->grandTotal(),
                'status_pembayaran' => 'menunggu',
                'batas_pembayaran' => $batasPembayaran,
            ]);

            $linesByTenant = [];
            foreach ($cartView->lines as $line) {
                if (! $line->available) {
                    continue;
                }
                $linesByTenant[$line->tenantId][] = $line;
            }
                        foreach ($linesByTenant as $tenantId => $tenantLines) {
                $subtotalBuku = collect($tenantLines)->sum(fn ($line) => $line->lineTotal);
                $komisiData = app(CommissionService::class)->calculate((int) $tenantId, (int) $subtotalBuku);

                            $subtotalBuku = collect($tenantLines)->sum(fn ($line) => $line->lineTotal);
                $komisiData = app(CommissionService::class)->calculate((int) $tenantId, (int) $subtotalBuku);

                $hasPhysical = collect($tenantLines)->contains(fn ($line) => $line->format !== 'ebook');

                $sellerOrder = SellerOrder::create([
                    'order_id' => $order->id,
                    'tenant_id' => $tenantId,
                    'commission_scheme_id' => $komisiData['commission_scheme_id'],
                    'metode_pemenuhan' => $hasPhysical ? 'kurir' : 'digital',
                    'subtotal_buku' => $subtotalBuku,
                    'ongkos_kirim' => 0,
                    'komisi_rate_snapshot' => $komisiData['komisi_rate_snapshot'],
                    'komisi_platform' => $komisiData['komisi_platform'],
                    'pendapatan_tenant' => $komisiData['pendapatan_tenant'],
                    'status_pesanan' => 'pending',
                ]);

                foreach ($tenantLines as $line) {
                    SellerOrderItem::create([
                        'seller_order_id' => $sellerOrder->id,
                        'book_id' => $line->bookId,
                        'judul_snapshot' => $line->title,
                        'jumlah' => $line->quantity,
                        'harga_satuan' => $line->unitPrice,
                    ]);
                }
            }

            $dbPaymentMethod = ($request->payment_method === 'qris') ? 'qris' : 'cash';

            return Payment::create([
                'order_id' => $order->id,
                'payment_method' => $dbPaymentMethod,
                'jumlah_bayar' => $cartView->grandTotal(),
                'idempotency_key' => bin2hex(random_bytes(16)),
                'status' => 'pending',
                'expires_at' => $batasPembayaran,
            ]);
        });

        $cartService->clear($user);

        return redirect()->route('payment.show', $payment->id);
    }

    public function confirm(Payment $payment)
    {
        if ($payment->status === 'settled' || $payment->order?->status_pembayaran === 'lunas') {
            return back()->with('info', 'Pembayaran ini sudah lunas.');
        }

        DB::transaction(function () use ($payment) {
            $payment->update([
                'status' => 'settled',
                'payment_time' => Carbon::now(),
                'confirmed_by' => Auth::id(),
            ]);

            $order = $payment->order;
            $order->update([
                'status_pembayaran' => 'lunas',
            ]);

            foreach ($order->sellerOrders as $sellerOrder) {
                foreach ($sellerOrder->items as $item) {
                    $book = Book::withoutGlobalScope(TenantScope::class)->find($item->book_id);
                    if ($book && $book->format_buku !== 'ebook') {
                        $book->decrement('stok', $item->jumlah);
                    }
                }
            }
        });

        return back()->with('success', 'Pembayaran berhasil dikonfirmasi! Pesanan & laporan penjualan toko telah diperbarui.');
    }
}
