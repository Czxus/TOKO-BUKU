{{-- Satu pintu /dashboard: isi halaman dipilih berdasarkan peran pengguna. --}}
@if (auth()->user()->isAdminPlatform())
    @include('dashboard.admin')
@elseif (auth()->user()->isSellerAdmin())
    @if (auth()->user()->tenant?->isActive())
        @include('dashboard.seller')
    @else
        @include('dashboard.seller-pending')
    @endif
@else
    @include('dashboard.pembeli')
@endif
