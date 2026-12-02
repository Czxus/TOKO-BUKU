<?php

namespace App\Http\Controllers;

use App\Models\SellerOrder;
use App\Models\Tenant;
use App\Models\TenantBalance;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use App\Models\AuditLog;
use App\Models\CommissionScheme;
use App\Models\Order;
use App\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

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
        /**
     * Halaman Pengaturan Komisi Platform (Default & Khusus Tenant)
     */
    public function commissions(Request $request): View
    {
        abort_unless($request->user()?->isAdminPlatform(), 403);

        $now = Carbon::now();
        $tenants = Tenant::query()->orderBy('nama_toko')->get();

        $defaultScheme = CommissionScheme::query()
            ->whereNull('tenant_id')
            ->where('berlaku_mulai', '<=', $now)
            ->where(function ($query) use ($now): void {
                $query->whereNull('berlaku_sampai')
                    ->orWhere('berlaku_sampai', '>=', $now);
            })
            ->latest('berlaku_mulai')
            ->first();

        $activeTenantSchemes = CommissionScheme::query()
            ->with('tenant')
            ->whereNotNull('tenant_id')
            ->where('berlaku_mulai', '<=', $now)
            ->where(function ($query) use ($now): void {
                $query->whereNull('berlaku_sampai')
                    ->orWhere('berlaku_sampai', '>=', $now);
            })
            ->latest('berlaku_mulai')
            ->get();

        $riwayatKomisi = CommissionScheme::query()
            ->with('tenant')
            ->latest('berlaku_mulai')
            ->limit(30)
            ->get();

        $totalKomisiTerkumpul = (int) SellerOrder::query()
            ->whereHas('order', function ($query): void {
                $query->whereIn('status_pembayaran', ['lunas', 'dibayar']);
            })
            ->sum('komisi_platform');

        return view('admin.commissions', compact(
            'tenants',
            'defaultScheme',
            'activeTenantSchemes',
            'riwayatKomisi',
            'totalKomisiTerkumpul'
        ));
    }

    /**
     * Simpan skema komisi baru (menutup skema aktif sebelumnya)
     */
    public function storeCommission(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($request->user()?->isAdminPlatform(), 403);

        $validated = $request->validate([
            'tenant_id' => ['nullable', 'integer', 'exists:tenants,id'],
            'persen_komisi' => ['required', 'numeric', 'min:0', 'max:100'],
            'berlaku_mulai' => ['nullable', 'date'],
        ], [
            'persen_komisi.required' => 'Persentase komisi wajib diisi.',
            'persen_komisi.numeric' => 'Persentase komisi harus berupa angka.',
            'persen_komisi.min' => 'Komisi minimal 0%.',
            'persen_komisi.max' => 'Komisi maksimal 100%.',
        ]);

        $tenantId = ! empty($validated['tenant_id']) ? (int) $validated['tenant_id'] : null;
        $rateDecimal = round(((float) $validated['persen_komisi']) / 100, 4);
        $berlakuMulai = ! empty($validated['berlaku_mulai'])
            ? Carbon::parse($validated['berlaku_mulai'])
            : Carbon::now();

        DB::transaction(function () use ($tenantId, $rateDecimal, $berlakuMulai, $auditLogger): void {
            $activeQuery = CommissionScheme::query()
                ->whereNull('berlaku_sampai')
                ->lockForUpdate();

            if ($tenantId === null) {
                $activeQuery->whereNull('tenant_id');
            } else {
                $activeQuery->where('tenant_id', $tenantId);
            }

            $active = $activeQuery->latest('berlaku_mulai')->first();
            $before = $active?->only(['id', 'tenant_id', 'persen_komisi', 'berlaku_mulai', 'berlaku_sampai']);

            if ($active !== null) {
                $active->forceFill([
                    'berlaku_sampai' => $berlakuMulai,
                ])->save();
            }

            $scheme = new CommissionScheme();
            $scheme->forceFill([
                'tenant_id' => $tenantId,
                'persen_komisi' => $rateDecimal,
                'berlaku_mulai' => $berlakuMulai,
                'berlaku_sampai' => null,
            ])->save();

            $auditLogger->record(
                entity: 'commission_scheme',
                entityId: $scheme->id,
                action: 'updated',
                before: $before,
                after: $scheme->only(['tenant_id', 'persen_komisi', 'berlaku_mulai']),
                tenantId: $tenantId,
            );
        });

        return back()->with('success', 'Ketentuan komisi platform berhasil diperbarui.');
    }

    /**
     * Halaman Audit Transaksi Platform & Log Aktivitas
     */
    public function auditTransactions(Request $request): View
    {
        abort_unless($request->user()?->isAdminPlatform(), 403);

        $search = trim((string) $request->query('q', ''));
        $tenantFilter = $request->query('tenant_id');
        $statusFilter = (string) $request->query('status', 'all');
        $tanggalDari = $request->query('dari');
        $tanggalSampai = $request->query('sampai');

        $tenants = Tenant::query()->orderBy('nama_toko')->get();
        $tenantNames = $tenants->pluck('nama_toko', 'id');

        $query = Order::query()
            ->with(['user', 'payment', 'sellerOrders.tenant', 'sellerOrders.items'])
            ->latest();

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('nomor_nota', 'like', '%'.$search.'%')
                    ->orWhereHas('user', function ($uq) use ($search): void {
                        $uq->where('name', 'like', '%'.$search.'%')
                            ->orWhere('email', 'like', '%'.$search.'%');
                    });
            });
        }

        if (! empty($tenantFilter)) {
            $query->whereHas('sellerOrders', function ($sq) use ($tenantFilter): void {
                $sq->where('tenant_id', (int) $tenantFilter);
            });
        }

        if ($statusFilter === 'lunas') {
            $query->whereIn('status_pembayaran', ['lunas', 'dibayar']);
        } elseif ($statusFilter === 'menunggu') {
            $query->where('status_pembayaran', 'menunggu');
        } elseif ($statusFilter === 'batal') {
            $query->where('status_pembayaran', 'batal');
        }

        if (! empty($tanggalDari)) {
            $query->whereDate('created_at', '>=', $tanggalDari);
        }

        if (! empty($tanggalSampai)) {
            $query->whereDate('created_at', '<=', $tanggalSampai);
        }

        $orders = $query->paginate(15)->withQueryString();

        $totalTransaksi = Order::query()->count();
        $transaksiLunas = Order::query()->whereIn('status_pembayaran', ['lunas', 'dibayar'])->count();
        $transaksiMenunggu = Order::query()->where('status_pembayaran', 'menunggu')->count();
        $nilaiTransaksiLunas = (int) Order::query()
            ->whereIn('status_pembayaran', ['lunas', 'dibayar'])
            ->sum('total_tagihan');

        $auditLogs = AuditLog::query()
            ->with('actor')
            ->latest('logged_at')
            ->limit(25)
            ->get();

        return view('admin.audit-transactions', compact(
            'orders',
            'tenants',
            'tenantNames',
            'auditLogs',
            'search',
            'tenantFilter',
            'statusFilter',
            'tanggalDari',
            'tanggalSampai',
            'totalTransaksi',
            'transaksiLunas',
            'transaksiMenunggu',
            'nilaiTransaksiLunas'
        ));
    }

    /**
     * Halaman Toko Mitra: daftar pendaftaran & toko beserta tombol setujui/tolak.
     * Pemetaan status: inactive = menunggu, active = disetujui, suspended = ditolak.
     */
    public function tenants(Request $request): View
    {
        abort_unless($request->user()?->isAdminPlatform(), 403);

        $statusMap = ['menunggu' => 'inactive', 'aktif' => 'active', 'ditolak' => 'suspended'];

        $statusFilter = (string) $request->query('status', 'menunggu');
        if ($statusFilter !== 'semua' && ! isset($statusMap[$statusFilter])) {
            $statusFilter = 'menunggu';
        }

        $search = trim((string) $request->query('q', ''));

        $query = Tenant::query()->with(['users', 'reviewer'])->latest();

        if ($statusFilter !== 'semua') {
            $query->where('status', $statusMap[$statusFilter]);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('nama_toko', 'like', '%'.$search.'%')
                    ->orWhere('domain_slug', 'like', '%'.$search.'%')
                    ->orWhere('kontak', 'like', '%'.$search.'%')
                    ->orWhereHas('users', function ($uq) use ($search): void {
                        $uq->where('name', 'like', '%'.$search.'%')
                            ->orWhere('email', 'like', '%'.$search.'%');
                    });
            });
        }

        $tenants = $query->paginate(10)->withQueryString();

        $jumlahMenunggu = Tenant::query()->where('status', 'inactive')->count();
        $jumlahAktif = Tenant::query()->where('status', 'active')->count();
        $jumlahDitolak = Tenant::query()->where('status', 'suspended')->count();

        return view('admin.tenants', compact(
            'tenants',
            'statusFilter',
            'search',
            'jumlahMenunggu',
            'jumlahAktif',
            'jumlahDitolak'
        ));
    }

    /**
     * Setujui pendaftaran toko baru (inactive/suspended -> active) dan siapkan saldo toko.
     */
    public function approveTenant(Request $request, Tenant $tenant, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($request->user()?->isAdminPlatform(), 403);

        $berhasil = DB::transaction(function () use ($request, $tenant, $auditLogger): bool {
            $terkini = Tenant::query()->lockForUpdate()->findOrFail($tenant->id);

            if ($terkini->isActive()) {
                return false;
            }

            $before = ['status' => $terkini->status];

            $terkini->forceFill([
                'status' => 'active',
                'ditinjau_oleh' => $request->user()->id,
                'ditinjau_pada' => now(),
                'catatan_penolakan' => null,
            ])->save();

            if (! TenantBalance::query()->where('tenant_id', $terkini->id)->exists()) {
                (new TenantBalance)->forceFill([
                    'tenant_id' => $terkini->id,
                    'saldo_tersedia' => 0,
                    'saldo_tertahan' => 0,
                ])->save();
            }

            $auditLogger->record(
                entity: 'tenant',
                entityId: $terkini->id,
                action: 'approved',
                before: $before,
                after: ['status' => 'active'],
                tenantId: $terkini->id,
            );

            return true;
        });

        if (! $berhasil) {
            return back()->with('error', "Toko \"{$tenant->nama_toko}\" sudah aktif.");
        }

        return back()->with('success', "Toko \"{$tenant->nama_toko}\" telah disetujui dan sekarang aktif.");
    }

    /**
     * Tolak pendaftaran toko baru (inactive -> suspended) beserta alasan penolakan.
     */
    public function rejectTenant(Request $request, Tenant $tenant, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($request->user()?->isAdminPlatform(), 403);

        $validated = $request->validateWithBag('reject', [
            'alasan' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'alasan.required' => 'Alasan penolakan wajib diisi agar calon mitra tahu apa yang perlu diperbaiki.',
            'alasan.min' => 'Alasan penolakan minimal 5 karakter.',
            'alasan.max' => 'Alasan penolakan maksimal 500 karakter.',
        ]);

        $berhasil = DB::transaction(function () use ($request, $tenant, $auditLogger, $validated): bool {
            $terkini = Tenant::query()->lockForUpdate()->findOrFail($tenant->id);

            if (! $terkini->isPending()) {
                return false;
            }

            $terkini->forceFill([
                'status' => 'suspended',
                'ditinjau_oleh' => $request->user()->id,
                'ditinjau_pada' => now(),
                'catatan_penolakan' => $validated['alasan'],
            ])->save();

            $auditLogger->record(
                entity: 'tenant',
                entityId: $terkini->id,
                action: 'rejected',
                before: ['status' => 'inactive'],
                after: ['status' => 'suspended'],
                tenantId: $terkini->id,
                metadata: ['alasan' => $validated['alasan']],
            );

            return true;
        });

        if (! $berhasil) {
            return back()->with('error', "Pendaftaran toko \"{$tenant->nama_toko}\" sudah ditinjau sebelumnya.");
        }

        return back()->with('success', "Pendaftaran toko \"{$tenant->nama_toko}\" telah ditolak.");
    }
}
