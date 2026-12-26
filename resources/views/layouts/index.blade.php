<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>@yield('title', 'Dashboard') · ProBisa</title>

    <link rel="icon" type="image/png" href="{{ asset('assets/images/logos/probisa-favicon-512.png') }}">

    <link rel="stylesheet" href="{{ asset('assets/css/styles.min.css') }}">

    <link rel="stylesheet" href="{{ asset('assets/css/layouts/layout.css') }}">

    <link rel="stylesheet" href="{{ asset('assets/css/layouts/student-sidebar.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/layouts/notifikasi.css') }}">
    @yield('ExtraCSS')
    @stack('styles')
</head>

<body>
    @php
        $layoutUser = Auth::user();
        $isAdmin = $layoutUser->isAdmin();

        if ($isAdmin) {
            $menus = [
                [
                    'route' => 'admin.dashboard',
                    'active' => ['admin.dashboard'],
                    'name' => 'Dashboard',
                    'icon' => 'layout-dashboard',
                ],
                [
                    'route' => 'akun.index',
                    'group' => 'Manajemen',
                    'active' => ['akun.*'],
                    'name' => 'Mahasiswa',
                    'icon' => 'users',
                ],
                [
                    'route' => 'materi.index',
                    'active' => ['materi.*'],
                    'name' => 'Pertemuan & Materi',
                    'icon' => 'file-upload',
                ],
                [
                    'route' => 'bank.index',
                    'active' => ['bank.*'],
                    'name' => 'Bank Soal',
                    'icon' => 'books',
                ],
                [
                    'route' => 'riwayat.index',
                    'active' => ['riwayat.*'],
                    'name' => 'Riwayat Pengerjaan',
                    'icon' => 'history',
                    'group' => 'Monitoring',
                ],
                [
                    'route' => 'laporan.index',
                    'active' => ['laporan.*'],
                    'name' => 'Laporan Soal',
                    'icon' => 'flag',
                ],
            ];
        } else {
            $menus = [
                [
                    'route' => 'mahasiswa.dashboard',
                    'group' => 'Umum',
                    'active' => ['mahasiswa.dashboard'],
                    'name' => 'Dashboard',
                    'icon' => 'layout-dashboard',
                ],
                [
                    'route' => 'latihan.index',
                    'group' => 'Pembelajaran',
                    'active' => [
                        'latihan.index',
                        'latihan.detail',
                    ],
                    'name' => 'Pertemuan',
                    'icon' => 'books',
                ],
                [
                    'route' => 'latihan.aktif',
                    'active' => ['latihan.aktif', 'latihan.kerjakan'],
                    'name' => 'Latihan Aktif',
                    'icon' => 'list-check',
                ],
                [
                    'route' => 'latihan.riwayat',
                    'group' => 'Evaluasi',
                    'active' => [
                        'latihan.riwayat',
                        'latihan.riwayat.detail',
                        'latihan.hasil',
                    ],
                    'name' => 'Riwayat Hasil',
                    'icon' => 'history',
                ],
            ];
        }
    @endphp

    <!-- Main Wrapper -->
    <div class="shell {{ $isAdmin ? '' : 'student-shell' }}" @unless($isAdmin) id="student-shell" @endunless>
        @unless($isAdmin)
            <script src="{{ asset('assets/js/student-sidebar.js') }}"></script>
        @endunless

        @include('layouts.sidebar')

        <!-- Content Wrapper -->
        <div class="minw0">

            @include('layouts.header')

            <main class="main-area p-3 p-lg-4">
                @include('layouts.alerts')
                @yield('content')
                @include('layouts.footer')
            </main>
        </div>
    </div>

    @include('layouts.notifikasi')
    <script src="{{ asset('assets/libs/bootstrap/dist/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('assets/js/notifikasi.js') }}" defer></script>
    <script src="{{ asset('assets/js/menu-search.js') }}"></script>

    @yield('ExtraJS')
    @stack('scripts')
</body>

</html>