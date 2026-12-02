<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Tenant;
use App\Models\TenantBalance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Volt\Volt;
use Tests\TestCase;

class TenantApprovalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_admin_platform_can_view_tenant_applications(): void
    {
        $admin = User::factory()->adminPlatform()->create();
        Tenant::factory()->pending()->create(['nama_toko' => 'Toko Calon Mitra']);

        $this->actingAs($admin)
            ->get(route('admin.tenants'))
            ->assertOk()
            ->assertSee('Toko Calon Mitra');
    }

    public function test_non_admin_cannot_access_tenant_review(): void
    {
        $tenant = Tenant::factory()->pending()->create();
        $seller = User::factory()->sellerAdmin($tenant)->create();
        $pembeli = User::factory()->create();

        $this->actingAs($seller)->get(route('admin.tenants'))->assertForbidden();
        $this->actingAs($pembeli)->get(route('admin.tenants'))->assertForbidden();
        $this->actingAs($seller)->patch(route('admin.tenants.approve', $tenant))->assertForbidden();
        $this->actingAs($pembeli)
            ->patch(route('admin.tenants.reject', $tenant), ['alasan' => 'Tidak lengkap'])
            ->assertForbidden();

        $this->assertSame('inactive', $tenant->fresh()->status);
    }

    public function test_admin_can_approve_pending_tenant(): void
    {
        $admin = User::factory()->adminPlatform()->create();
        $tenant = Tenant::factory()->pending()->create();

        $this->actingAs($admin)
            ->patch(route('admin.tenants.approve', $tenant))
            ->assertRedirect()
            ->assertSessionHas('success');

        $tenant->refresh();

        $this->assertSame('active', $tenant->status);
        $this->assertSame($admin->id, $tenant->ditinjau_oleh);
        $this->assertNotNull($tenant->ditinjau_pada);
        $this->assertNull($tenant->catatan_penolakan);
        $this->assertTrue(TenantBalance::query()->where('tenant_id', $tenant->id)->exists());
        $this->assertTrue(AuditLog::query()
            ->where('entity', 'tenant')
            ->where('entity_id', (string) $tenant->id)
            ->where('action', 'approved')
            ->exists());
    }

    public function test_admin_can_reject_pending_tenant_with_reason(): void
    {
        $admin = User::factory()->adminPlatform()->create();
        $tenant = Tenant::factory()->pending()->create();

        $this->actingAs($admin)
            ->patch(route('admin.tenants.reject', $tenant), ['alasan' => 'Alamat gudang tidak lengkap'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $tenant->refresh();

        $this->assertSame('suspended', $tenant->status);
        $this->assertSame('Alamat gudang tidak lengkap', $tenant->catatan_penolakan);
        $this->assertSame($admin->id, $tenant->ditinjau_oleh);
        $this->assertTrue(AuditLog::query()
            ->where('entity_id', (string) $tenant->id)
            ->where('action', 'rejected')
            ->exists());
    }

    public function test_reject_requires_a_reason(): void
    {
        $admin = User::factory()->adminPlatform()->create();
        $tenant = Tenant::factory()->pending()->create();

        $this->actingAs($admin)
            ->patch(route('admin.tenants.reject', $tenant), ['alasan' => ''])
            ->assertSessionHasErrors('alasan', null, 'reject');

        $this->assertSame('inactive', $tenant->fresh()->status);
    }

    public function test_active_tenant_cannot_be_rejected_from_review_page(): void
    {
        $admin = User::factory()->adminPlatform()->create();
        $tenant = Tenant::factory()->create();

        $this->actingAs($admin)
            ->patch(route('admin.tenants.reject', $tenant), ['alasan' => 'Percobaan menolak toko aktif'])
            ->assertSessionHas('error');

        $this->assertSame('active', $tenant->fresh()->status);
    }

    public function test_rejected_tenant_can_be_approved_again(): void
    {
        $admin = User::factory()->adminPlatform()->create();
        $tenant = Tenant::factory()->suspended()->create();
        $tenant->forceFill(['catatan_penolakan' => 'Data kurang'])->save();

        $this->actingAs($admin)
            ->patch(route('admin.tenants.approve', $tenant))
            ->assertSessionHas('success');

        $tenant->refresh();

        $this->assertSame('active', $tenant->status);
        $this->assertNull($tenant->catatan_penolakan);
    }

    public function test_prospective_seller_can_register_store_as_pending(): void
    {
        $this->get('/register-toko')
            ->assertOk()
            ->assertSeeVolt('pages.auth.register-toko');

        Volt::test('pages.auth.register-toko')
            ->set('name', 'Budi Penjual')
            ->set('email', 'budi@tokobaru.test')
            ->set('password', 'password-rahasia')
            ->set('password_confirmation', 'password-rahasia')
            ->set('nama_toko', 'Toko Buku Baru')
            ->set('kontak', '081234567890')
            ->set('alamat_gudang', 'Jl. Merdeka No. 1, Banyuwangi')
            ->call('register')
            ->assertHasNoErrors()
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticated();

        $tenant = Tenant::query()->where('domain_slug', 'toko-buku-baru')->firstOrFail();
        $this->assertSame('inactive', $tenant->status);

        $user = User::query()->where('email', 'budi@tokobaru.test')->firstOrFail();
        $this->assertSame('seller_admin', $user->role);
        $this->assertSame($tenant->id, $user->tenant_id);
    }

    public function test_registration_rejects_duplicate_slug(): void
    {
        Tenant::factory()->create(['domain_slug' => 'toko-terpakai']);

        Volt::test('pages.auth.register-toko')
            ->set('name', 'Budi Penjual')
            ->set('email', 'budi2@tokobaru.test')
            ->set('password', 'password-rahasia')
            ->set('password_confirmation', 'password-rahasia')
            ->set('nama_toko', 'Toko Terpakai')
            ->set('kontak', '081234567890')
            ->set('alamat_gudang', 'Jl. Merdeka No. 1, Banyuwangi')
            ->call('register')
            ->assertHasErrors(['domain_slug']);
    }

    public function test_pending_seller_sees_waiting_status_and_cannot_open_store_pages(): void
    {
        $tenant = Tenant::factory()->pending()->create(['nama_toko' => 'Toko Menunggu']);
        $seller = User::factory()->sellerAdmin($tenant)->create();

        $this->actingAs($seller)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('sedang ditinjau');

        $this->actingAs($seller)
            ->get(route('tenant.books', $tenant->domain_slug))
            ->assertForbidden();
    }

    public function test_rejected_seller_sees_the_rejection_reason(): void
    {
        $tenant = Tenant::factory()->suspended()->create();
        $tenant->forceFill(['catatan_penolakan' => 'Alamat gudang tidak valid'])->save();
        $seller = User::factory()->sellerAdmin($tenant)->create();

        $this->actingAs($seller)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Alamat gudang tidak valid');
    }
}
