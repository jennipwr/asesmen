
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>@yield('title') · ProBisa</title>

    <link rel="icon" href="{{ asset('assets/images/logos/probisa-favicon-512.png') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/styles.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/layouts/layout.css') }}">

    @yield('ExtraCSS')
</head>

<body class="quiz-workspace">
    <header class="quiz-navbar">
        <div class="quiz-navbar-inner">
            <img
                src="{{ asset('assets/images/logos/probisa-logo-light.svg') }}"
                alt="ProBisa"
                class="quiz-brand"
            >

            <div class="quiz-navbar-actions">
                <div class="quiz-clock" aria-label="Durasi pengerjaan">
                    <svg
                        xmlns="http://www.w3.org/2000/svg"
                        width="27"
                        height="27"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <circle cx="12" cy="14" r="8.5"/>
                        <path d="M9 2h6"/>
                        <path d="M12 2v3.5"/>
                        <path d="M12 9v5l3 2"/>
                        <path d="M18 6l2-2"/>
                    </svg>

                    <span data-timer>00:00</span>
                </div>

                <a
                    href="{{ route('latihan.aktif') }}"
                    class="btn btn-primary quiz-exit"
                    data-exit
                >
                    <i class="ti ti-logout" aria-hidden="true"></i>
                    Keluar
                </a>
            </div>
        </div>
    </header>

    <main class="quiz-main">
        @include('layouts.alerts')
        @yield('content')
    </main>

    <script src="{{ asset('assets/libs/bootstrap/dist/js/bootstrap.bundle.min.js') }}"></script>

    @yield('ExtraJS')
</body>
</html>
