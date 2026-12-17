<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Order;
use App\Models\Scopes\TenantScope;
use Illuminate\Support\Facades\Auth;

class BuyerOrderController extends Controller
{
    /** Daftar pesanan milik pembeli yang sedang login. */
    public function index()
    {
        $orders = Order::query()
            ->where('user_id', Auth::id())
            ->with(['payment', 'sellerOrders.tenant', 'sellerOrders.items'])
            ->latest()
            ->get();

        return view('buyer.orders.index', compact('orders'));
    }

    /** Detail satu pesanan: buku apa saja yang dipesan, per toko. */
    public function show(Order $order)
    {
        // Pembeli hanya boleh melihat pesanannya sendiri.
        abort_unless($order->user_id === Auth::id(), 403);

        $order->load(['payment', 'sellerOrders.tenant', 'sellerOrders.items']);

        // Sampul buku (lewati TenantScope karena pembeli bukan anggota toko).
        $bookIds = $order->sellerOrders->flatMap->items->pluck('book_id')->unique();
        $covers = Book::withoutGlobalScope(TenantScope::class)
            ->whereIn('id', $bookIds)
            ->pluck('foto_sampul', 'id');

        return view('buyer.orders.show', compact('order', 'covers'));
    }
}