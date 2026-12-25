@php
    $namaUser = $layoutUser->nama;
    $initial = collect(preg_split('/\s+/u', trim($namaUser), -1, PREG_SPLIT_NO_EMPTY))
        ->take(2)->map(fn ($kata) => mb_strtoupper(mb_substr($kata, 0, 1)))->implode('');
    $roleLabel = $isAdmin ? 'Administrator' : 'Mahasiswa';
@endphp
<header class="topbar d-flex align-items-center justify-content-between gap-3 px-3 px-lg-4">
    <button type="button" class="notification-trigger probisa-notification-trigger" data-bs-toggle="modal" data-bs-target="#modal-notifikasi" aria-label="Notifikasi">
        <i class="ti ti-bell" aria-hidden="true"></i>
        <span id="badge-notifikasi" class="probisa-notification-badge d-none"></span>
    </button>
    <div class="dropdown account-dropdown">
        <button id="account-menu" type="button" class="account-trigger" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menu akun {{ $namaUser }}">
            <span class="header-avatar" aria-hidden="true">{{ $initial }}</span>
            <span class="account-trigger-text">
                <span class="account-name">{{ $namaUser }}</span>
                <small>{{ $roleLabel }}</small>
            </span>
            <i class="ti ti-chevron-down account-chevron" aria-hidden="true"></i>
        </button>
        <div class="dropdown-menu dropdown-menu-end account-menu" aria-labelledby="account-menu">
            <div class="account-summary">
                <div class="account-full-name">{{ $namaUser }}</div>
                <div class="account-email">{{ $layoutUser->email }}</div>
            </div>
            <div class="account-divider"></div>
            <a href="{{ route('profile.edit') }}" class="dropdown-item account-action {{ request()->routeIs('profile.*') ? 'account-current' : '' }}">
                <i class="ti ti-user-circle" aria-hidden="true"></i>
                <span>Edit akun</span>
            </a>
            <form action="{{ route('logout') }}" method="POST" class="m-0">
                @csrf
                <button type="submit" class="dropdown-item account-action account-logout">
                    <i class="ti ti-logout" aria-hidden="true"></i>
                    <span>Keluar</span>
                </button>
            </form>
        </div>
    </div>
</header>
