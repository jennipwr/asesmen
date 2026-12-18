<!-- Sidebar Start -->
<aside class="sidenav" @unless($isAdmin) id="student-sidebar" @endunless>
    <nav aria-label="Menu utama">
        <!-- Logo -->
        <a href="{{ route($layoutUser->dashboardRoute()) }}"
           class="brand d-block mb-4 ps-2">
            <img src="{{ asset('assets/images/logos/probisa-logo-light.svg') }}"
                 alt="ProBisa"
                 width="166">
            @unless($isAdmin)
                <img class="student-brand-symbol" src="{{ asset('assets/images/logos/probisa-favicon-512.png') }}" alt="" width="40">
            @endunless
        </a>

        @unless($isAdmin)
            <button type="button" class="student-sidebar-toggle" aria-controls="student-menu" aria-expanded="true" aria-label="Tutup sidebar" title="Tutup sidebar">
                <i class="ti ti-chevron-left" aria-hidden="true"></i>
            </button>
        @endunless

        <!-- Menu Utama -->
        @if ($isAdmin)
        <span class="menu-label small text-muted fw-semibold px-2 my-2">
            MENU UTAMA
        </span>

        @endif
        <div class="nav flex-column" @unless($isAdmin) id="student-menu" @endunless>
            @foreach ($menus as $menu)
                @if (isset($menu['group']))
                    <span class="menu-label small text-muted fw-semibold px-2 mt-3 mb-2">
                        {{ mb_strtoupper($menu['group']) }}
                    </span>
                @endif
                <a href="{{ route($menu['route']) }}"
                   @unless($isAdmin) aria-label="{{ $menu['name'] }}" @endunless
                   class="nav-link d-flex align-items-center gap-2
                   {{ request()->routeIs(...$menu['active']) ? 'active' : '' }}">
                    <i class="ti ti-{{ $menu['icon'] }}"
                       aria-hidden="true">
                    </i>
                    <span>{{ $menu['name'] }}</span>
                </a>

            @endforeach

        </div>

    </nav>
</aside>
<!-- Sidebar End -->