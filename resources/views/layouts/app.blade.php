<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>@yield('title', 'Dashboard') · ProBisa</title>
  <link rel="icon" type="image/png" href="{{ asset('assets/images/logos/probisa-favicon-512.png') }}">
  <link rel="stylesheet" href="{{ asset('assets/css/styles.min.css') }}">

  <style>
    body {
      background: #f5f7fb;
    }

    .shell {
      display: grid;
      grid-template-columns: 250px minmax(0, 1fr);
      min-height: 100vh;
    }

    .sidenav {
      background: white;
      border-right: 1px solid #e8edf4;
      padding: 24px 16px;
    }

    .sidenav nav {
      position: sticky;
      top: 24px;
      min-height: calc(100vh - 48px);
      display: flex;
      flex-direction: column;
    }

    .sidenav .nav-link {
      color: #2a3547;
      border-radius: 8px;
      margin-bottom: 4px;
      padding: 10px 12px;
    }

    .sidenav .nav-link:hover,
    .sidenav .active {
      background: #ecf2ff;
      color: #295bce;
    }

    .sidenav .ti,
    .topbar .ti {
      font-size: 1.15rem;
    }

    .topbar {
      background: #fff;
      border-bottom: 1px solid #e8edf4;
      position: sticky;
      top: 0;
      z-index: 20;
    }

    .main-area {
      max-width: 1440px;
      margin: auto;
    }

    .card {
      border: 1px solid #e9eef6;
      box-shadow: 0 3px 12px #213e7408;
    }

    .minw0 {
      min-width: 0;
    }

    .prewrap {
      white-space: pre-wrap;
      overflow-wrap: anywhere;
    }

    .status {
      white-space: nowrap;
    }

    @media (max-width: 767.98px) {
      .shell {
        display: block;
      }

      .sidenav {
        padding: 12px;
        border-right: 0;
      }

      .sidenav nav {
        min-height: 0;
      }

      .sidenav nav .nav {
        display: flex;
        flex-direction: row !important;
        flex-wrap: wrap;
      }

      .sidenav .nav-link {
        padding: 6px 8px;
      }

      .sidenav .brand,
      .sidenav .akun-kiri,
      .sidenav .menu-label {
        display: none !important;
      }
    }
  </style>
</head>
<body>
  @php
    $user = auth()->user();
    $menus = $user->isAdmin()
      ? [
          ['admin.dashboard', 'admin.dashboard', 'Dashboard', 'layout-dashboard'],
          ['akun.index', 'akun.*', 'Mahasiswa', 'users'],
          ['materi.index', 'materi.*', 'Pertemuan & Materi', 'file-upload'],
          ['bank.index', 'bank.*', 'Bank Soal', 'books'],
          ['laporan.index', 'laporan.*', 'Laporan Soal', 'flag'],
        ]
      : [
          ['mahasiswa.dashboard', 'mahasiswa.dashboard', 'Dashboard', 'layout-dashboard'],
          ['latihan.index', 'latihan.index|latihan.detail', 'Pertemuan', 'books'],
          ['latihan.aktif', 'latihan.kerjakan', 'Latihan Aktif', 'list-check'],
          ['latihan.riwayat', 'latihan.riwayat|latihan.hasil', 'Riwayat Hasil', 'history'],
        ];
  @endphp

  <div class="shell">
    {{-- Sidebar Navigasi --}}
    <aside class="sidenav">
      <nav aria-label="Menu utama">
        <a class="brand d-block mb-4 ps-2" href="{{ route($user->dashboardRoute()) }}">
          <img src="{{ asset('assets/images/logos/dark-logo.svg') }}" alt="Modernize" width="155">
        </a>

        <span class="menu-label small text-muted fw-semibold px-2 my-2">MENU UTAMA</span>

        <div class="nav flex-column">
          @foreach ($menus as $menu)
            @php
              [$link, $pattern, $name, $icon] = $menu;
              $isActive = $pattern && request()->routeIs(...explode('|', $pattern));
              $url = route($link) . ($menu[4] ?? '');
            @endphp
            <a
              class="nav-link d-flex align-items-center gap-2 {{ $isActive ? 'active' : '' }}"
              href="{{ $url }}"
            >
              <i class="ti ti-{{ $icon }}" aria-hidden="true"></i>
              {{ $name }}
            </a>
          @endforeach
        </div>

        <div class="akun-kiri mt-auto pt-4">
          <p class="small text-muted fw-semibold px-2 mb-2">AKUN</p>
          <a class="nav-link bg-light d-flex align-items-center gap-2" href="{{ route('profile.edit') }}">
            <i class="ti ti-user" aria-hidden="true"></i>
            <span class="text-truncate">
              {{ $user->nama }}
              <small class="d-block text-muted">
                {{ $user->isAdmin() ? 'Admin sistem' : 'Mahasiswa' }}
              </small>
            </span>
          </a>
        </div>
      </nav>
    </aside>

    {{-- Konten Utama --}}
    <div class="minw0">
      <header class="topbar d-flex align-items-center justify-content-between gap-3 px-3 px-lg-4 py-3">
        <a class="fw-semibold text-dark" href="{{ route($user->dashboardRoute()) }}">Modernize</a>

        <div class="d-flex align-items-center gap-3">
          <form id="menu-search" class="d-none d-sm-block" role="search">
            <input
              class="form-control form-control-sm"
              type="search"
              list="menu-list"
              placeholder="Cari menu..."
              aria-label="Cari menu"
            >
            <datalist id="menu-list">
              @foreach ($menus as $menu)
                <option data-url="{{ route($menu[0]) . ($menu[4] ?? '') }}" value="{{ $menu[2] }}"></option>
              @endforeach
              <option data-url="{{ route('profile.edit') }}" value="Profil saya"></option>
            </datalist>
          </form>

          <div class="dropdown">
            <button
              class="btn btn-light rounded-circle d-flex align-items-center p-1"
              data-bs-toggle="dropdown"
              type="button"
              aria-expanded="false"
              aria-label="Menu akun"
            >
              <span
                class="rounded-circle bg-primary text-white d-inline-flex justify-content-center align-items-center"
                style="width: 28px; height: 28px"
              >
                {{ mb_strtoupper(mb_substr($user->nama, 0, 1)) }}
              </span>
            </button>

            <div class="dropdown-menu dropdown-menu-end p-2">
              <a class="dropdown-item" href="{{ route('profile.edit') }}">Edit akun saya</a>
              <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="dropdown-item text-danger" type="submit">Keluar</button>
              </form>
            </div>
          </div>
        </div>
      </header>

      <main class="main-area p-3 p-lg-4">
        @if (session('success'))
          <div class="alert alert-success" role="status">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
          <div class="alert alert-danger" role="alert">
            <ul class="mb-0">
              @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div>
        @endif

        @yield('content')
      </main>
    </div>
  </div>

  <script src="{{ asset('assets/libs/bootstrap/dist/js/bootstrap.bundle.min.js') }}"></script>
  <script>
    const menuSearchForm = document.getElementById('menu-search');
    const menuSearchInput = menuSearchForm?.querySelector('input');

    menuSearchForm?.addEventListener('submit', (event) => {
      event.preventDefault();
      const query = menuSearchInput.value.trim().toLowerCase();
      if (!query) return;

      const options = [...document.querySelectorAll('#menu-list option')];
      const match =
        options.find((o) => o.value.toLowerCase() === query) ||
        options.find((o) => o.value.toLowerCase().includes(query));

      if (match) {
        location.href = match.dataset.url;
      } else {
        menuSearchInput.setCustomValidity('Menu tidak ditemukan.');
        menuSearchInput.reportValidity();
      }
    });

    menuSearchInput?.addEventListener('input', () => {
      menuSearchInput.setCustomValidity('');
    });
  </script>
  @stack('scripts')
</body>
</html>