<?php

namespace App\Http\Controllers;

use App\Models\SellerOrder;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class AdminPlatformWorkspaceController extends Controller
{
    /**
     * Halaman Pemecahan Dana (Split Payment / Pencairan per Toko)
     */
    public function fundSplits(Request $request)
    {
        abort_unless($request->user()?->isAdminPlatform(), 403);

        $tenantFilter = $request->query('tenant_id');
        $paymentFilter = $request->query('payment_status', 'all'); // all | lunas | menunggu

        $tenants = Tenant::orderBy('nama_toko')->get();

        $query = SellerOrder::with(['order.user', 'order.payment', 'tenant', 'items'])
            ->latest();

        if (! empty($tenantFilter)) {
            $query->where('tenant_id', $tenantFilter);
        }

        if ($paymentFilter === 'lunas') {
            $query->whereHas('order', fn ($q) => $q->where('status_pembayaran', 'lunas'));
        } elseif ($paymentFilter === 'menunggu') {
            $query->whereHas('order', fn ($q) => $q->where('status_pembayaran', '!=', 'lunas'));
        }

        $splits = $query->get();

        // Ringkasan pemecahan dana real-time dari transaksi lunas
        $paidSplits = SellerOrder::whereHas('order', fn ($q) => $q->where('status_pembayaran', 'lunas'))->get();

        $totalBrutoLunas = (int) $paidSplits->sum('subtotal_buku');
        $totalKomisiPlatform = (int) $paidSplits->sum('komisi_platform');
        $totalHakSeller = (int) $paidSplits->sum('pendapatan_tenant');
        $jumlahTransaksiLunas = $paidSplits->count();

        return view('admin.fund-splits', compact(
            'splits',
            'tenants',
            'tenantFilter',
            'paymentFilter',
            'totalBrutoLunas',
            'totalKomisiPlatform',
            'totalHakSeller',
            'jumlahTransaksiLunas'
        ));
    }

    /**
     * Tandai pemecahan dana / penyelesaian sub-pesanan toko oleh Admin Platform
     */
    public function settleSplit(Request $request, SellerOrder $sellerOrder)
    {
        abort_unless($request->user()?->isAdminPlatform(), 403);

        $sellerOrder->update([
            'status_pesanan' => 'selesai',
        ]);

        return back()->with(
            'success',
            'Pemecahan dana untuk #' . ($sellerOrder->order?->nomor_nota ?? 'SO-' . $sellerOrder->id) . ' (' . ($sellerOrder->tenant?->nama_toko ?? 'Toko') . ') telah ditandai selesai.'
        );
    }

    /**
     * Halaman Pengguna (Menampilkan Admin Seller terdaftar + seller baru yang mendaftar)
     */
    public function users(Request $request)
    {
        abort_unless($request->user()?->isAdminPlatform(), 403);

        $search = trim((string) $request->query('q', ''));
        $roleScope = $request->query('scope', 'sellers'); // sellers | all

        $hasTenantIdCol = Schema::hasColumn('users', 'tenant_id');

        $query = User::query()
            ->with('tenant')
            ->latest();

        if ($roleScope === 'sellers') {
            $query->where(function ($q) use ($hasTenantIdCol) {
                if ($hasTenantIdCol) {
                    $q->whereNotNull('tenant_id');
                }
                $q->orWhereHas('tenant');
            });
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                    ->orWhere('email', 'like', '%' . $search . '%')
                    ->orWhereHas('tenant', function ($tq) use ($search) {
                        $tq->where('nama_toko', 'like', '%' . $search . '%')
                            ->orWhere('domain_slug', 'like', '%' . $search . '%');
                    });
            });
        }

        $users = $query->get();

        // Hitung khusus admin seller yang terdaftar secara dinamis
        $sellerUsersQuery = User::query()->with('tenant');
        if ($hasTenantIdCol) {
            $sellerUsersQuery->where(function ($q) {
                $q->whereNotNull('tenant_id')->orWhereHas('tenant');
            });
        } else {
            $sellerUsersQuery->whereHas('tenant');
        }
        $sellerUsers = $sellerUsersQuery->get();

        $totalSellerAdmin = $sellerUsers->count();
        $sellerAktif = $sellerUsers->filter(fn ($u) => $u->tenant?->status === 'active')->count();
        $sellerMenunggu = $sellerUsers->filter(fn ($u) => $u->tenant?->status !== 'active')->count();
        $totalSemuaUser = User::count();

        return view('admin.users', compact(
            'users',
            'search',
            'roleScope',
            'totalSellerAdmin',
            'sellerAktif',
            'sellerMenunggu',
            'totalSemuaUser'
        ));
    }
}