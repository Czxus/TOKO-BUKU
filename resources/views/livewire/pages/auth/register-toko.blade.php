<?php

use App\Models\Tenant;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('layouts.guest')] class extends Component
{
    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';
    public string $nama_toko = '';
    public string $domain_slug = '';
    public string $kontak = '';
    public string $alamat_gudang = '';

    public bool $slugDiubahManual = false;

    /**
     * Slug mengikuti nama toko sampai pendaftar mengubahnya sendiri.
     */
    public function updatedNamaToko(string $value): void
    {
        if (! $this->slugDiubahManual) {
            $this->domain_slug = Str::slug($value);
        }
    }

    public function updatedDomainSlug(string $value): void
    {
        $this->slugDiubahManual = true;
        $this->domain_slug = Str::slug($value);
    }

    /**
     * Ajukan pendaftaran toko mitra. Toko berstatus `inactive` (menunggu)
     * sampai Admin Platform menyetujuinya.
     */
    public function register(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
            'nama_toko' => ['required', 'string', 'max:120'],
            'domain_slug' => [
                'required', 'string', 'min:3', 'max:100',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                'not_in:admin,api,login,register,katalog,store,buku,keranjang,dashboard,profile,payment,payments,tenant',
                'unique:tenants,domain_slug',
            ],
            'kontak' => ['required', 'string', 'regex:/^[0-9+\-\s]{8,30}$/'],
            'alamat_gudang' => ['required', 'string', 'min:10', 'max:500'],
        ], [
            'domain_slug.regex' => 'Alamat toko hanya boleh huruf kecil, angka, dan tanda hubung.',
            'domain_slug.unique' => 'Alamat toko ini sudah dipakai, coba yang lain.',
            'domain_slug.not_in' => 'Alamat toko ini tidak dapat digunakan.',
            'kontak.regex' => 'Nomor kontak tidak valid.',
            'alamat_gudang.min' => 'Alamat gudang minimal 10 karakter.',
        ]);

        $user = DB::transaction(function () use ($validated): User {
            $tenant = (new Tenant)->forceFill([
                'nama_toko' => $validated['nama_toko'],
                'domain_slug' => $validated['domain_slug'],
                'alamat_gudang' => $validated['alamat_gudang'],
                'kontak' => $validated['kontak'],
                'status' => 'inactive',
            ]);
            $tenant->save();

            $user = (new User)->forceFill([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'role' => 'seller_admin',
                'status' => 'active',
                'tenant_id' => $tenant->id,
            ]);
            $user->save();

            return $user;
        });

        event(new Registered($user));

        Auth::login($user);

        app(AuditLogger::class)->record(
            entity: 'tenant',
            entityId: $user->tenant_id,
            action: 'registered',
            after: ['status' => 'inactive', 'domain_slug' => $validated['domain_slug']],
            tenantId: $user->tenant_id,
        );

        $this->redirect(route('dashboard', absolute: false), navigate: true);
    }
}; ?>

<div>
    <div class="mb-8 space-y-2">
        <h2 class="font-serif text-3xl font-semibold">Daftar sebagai toko mitra</h2>
        <p class="text-sm text-gray-600">Ajukan toko Anda untuk berjualan di platform. Pendaftaran akan ditinjau Admin Platform sebelum toko tampil di katalog.</p>
    </div>

    <form wire:submit="register" class="space-y-5">
        <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Data pemilik</p>

        <div>
            <x-input-label for="name" value="Nama pemilik / penanggung jawab" />
            <x-text-input wire:model="name" id="name" class="block mt-1 w-full" type="text" name="name" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input wire:model="email" id="email" class="block mt-1 w-full" type="email" name="email" placeholder="nama@email.com" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password" value="Kata sandi" />
            <x-text-input wire:model="password" id="password" class="block mt-1 w-full" type="password" name="password" placeholder="Minimal 8 karakter" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password_confirmation" value="Ulangi kata sandi" />
            <x-text-input wire:model="password_confirmation" id="password_confirmation" class="block mt-1 w-full" type="password" name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <p class="pt-2 text-xs font-semibold uppercase tracking-wide text-gray-500">Data toko</p>

        <div>
            <x-input-label for="nama_toko" value="Nama toko" />
            <x-text-input wire:model.live.debounce.400ms="nama_toko" id="nama_toko" class="block mt-1 w-full" type="text" name="nama_toko" placeholder="Toko Buku Harapan" required />
            <x-input-error :messages="$errors->get('nama_toko')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="domain_slug" value="Alamat toko (slug)" />
            <x-text-input wire:model.blur="domain_slug" id="domain_slug" class="block mt-1 w-full" type="text" name="domain_slug" placeholder="toko-buku-harapan" required />
            <p class="mt-1 text-xs text-gray-500">Dipakai pada tautan toko Anda: /store/{{ $domain_slug !== '' ? $domain_slug : 'alamat-toko' }}</p>
            <x-input-error :messages="$errors->get('domain_slug')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="kontak" value="Nomor kontak (WhatsApp/telepon)" />
            <x-text-input wire:model="kontak" id="kontak" class="block mt-1 w-full" type="text" name="kontak" placeholder="081234567890" required />
            <x-input-error :messages="$errors->get('kontak')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="alamat_gudang" value="Alamat gudang / pengiriman" />
            <textarea wire:model="alamat_gudang" id="alamat_gudang" name="alamat_gudang" rows="3" required
                      class="block mt-1 w-full rounded-lg border-[#A9B5B2] text-sm focus:border-hijau focus:ring-hijau"></textarea>
            <x-input-error :messages="$errors->get('alamat_gudang')" class="mt-2" />
        </div>

        <x-primary-button class="w-full">Ajukan pendaftaran toko</x-primary-button>
    </form>

    <p class="mt-6 text-center text-sm text-gray-600">
        Sudah punya akun?
        <a href="{{ route('login') }}" wire:navigate class="font-semibold text-hijau hover:underline">Masuk</a>
    </p>
</div>
