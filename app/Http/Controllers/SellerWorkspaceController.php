<?php

namespace App\Http\Controllers;

use App\Models\SellerOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SellerWorkspaceController extends Controller
{
    public function orders(Request $request)
    {
        $tenantId = Auth::user()->tenant_id;
        $statusFilter = $request->query('status');

        $query = SellerOrder::with(['order.user', 'items'])
            ->where('tenant_id', $tenantId)
            ->latest();

        if ($statusFilter && in_array($statusFilter, ['pending', 'diproses', 'dikirim', 'selesai'])) {
            $query->where('status_pesanan', $statusFilter);
        }

        $orders = $query->get();

        return view('seller.orders', compact('orders', 'statusFilter'));
    }

    public function updateOrderStatus(Request $request, SellerOrder $sellerOrder)
    {
        abort_if($sellerOrder->tenant_id !== Auth::user()->tenant_id, 403);

        if ($request->action === 'proses') {
            $sellerOrder->update(['status_pesanan' => 'diproses']);
            return back()->with('success', 'Pesanan sedang diproses.');
        }

        if ($request->action === 'kirim') {
            $request->validate([
                'kurir' => 'required|string|max:50',
                'nomor_resi' => 'required|string|max:100',
            ]);

            $sellerOrder->update([
                'status_pesanan' => 'dikirim',
                'kurir' => $request->kurir,
                'nomor_resi' => $request->nomor_resi,
            ]);
            return back()->with('success', 'Nomor resi tersimpan & pesanan dikirim.');
        }

        if ($request->action === 'selesai') {
            $sellerOrder->update(['status_pesanan' => 'selesai']);
            return back()->with('success', 'Pesanan ditandai selesai.');
        }

        return back();
    }

    public function salesReport(Request $request)
    {
        $tenantId = Auth::user()->tenant_id;
        $bulan = $request->query('bulan', now()->format('Y-m'));

        $paidOrders = SellerOrder::with(['order.user', 'order.payment', 'items'])
            ->where('tenant_id', $tenantId)
            ->whereHas('order', fn($q) => $q->where('status_pembayaran', 'lunas'))
            ->where('created_at', 'like', $bulan . '%')
            ->latest()
            ->get();

        $totalOmzetKotor = $paidOrders->sum('subtotal_buku');
        $totalKomisi = $paidOrders->sum('komisi_platform');
        $totalPendapatanBersih = $paidOrders->sum('pendapatan_tenant');
        $totalBukuTerjual = $paidOrders->flatMap->items->sum('jumlah');

        return view('seller.reports', compact(
            'paidOrders',
            'bulan',
            'totalOmzetKotor',
            'totalKomisi',
            'totalPendapatanBersih',
            'totalBukuTerjual'
        ));
    }
}