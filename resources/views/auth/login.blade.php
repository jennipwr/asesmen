<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · ProBisa</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/images/logos/probisa-favicon-512.png') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/styles.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/auth/login.css') }}">
    <script src="{{ asset('assets/js/auth/login.js') }}" defer></script>
</head>
<body class="probisa-login">
    <main class="login-layout">
        <section class="login-main" aria-labelledby="login-title">
            <img class="login-logo" src="{{ asset('assets/images/logos/probisa-logo-light.svg') }}" alt="ProBisa">
            <div class="login-form-wrap">
                <h1 id="login-title">Selamat datang!</h1>
                <p class="login-intro">Masuk untuk melanjutkan ke akun Anda.</p>
                @if($errors->any())
                    <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
                @endif
                <form method="POST" action="{{ route('login') }}">
                    @csrf
                    <div class="login-field">
                        <label for="email" class="form-label">Alamat email</label>
                        <input id="email" name="email" class="form-control @error('email') is-invalid @enderror" type="email" value="{{ old('email') }}" placeholder="Masukkan email" autocomplete="username" required autofocus>
                    </div>
                    <div class="login-field">
                        <label for="password" class="form-label">Kata sandi</label>
                        <div class="login-password">
                            <input id="password" name="password" class="form-control @error('password') is-invalid @enderror" type="password" placeholder="Masukkan kata sandi" autocomplete="current-password" required>
                            <button type="button" id="toggle-password" class="password-toggle" aria-label="Tampilkan kata sandi" aria-pressed="false" aria-controls="password" hidden>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/><path class="eye-slash" d="M3 3l18 18"/></svg>
                            </button>
                        </div>
                    </div>
                    <button type="submit" class="btn login-submit w-100">Masuk</button>
                </form>
            </div>
            <!-- <footer class="login-footer">&copy; {{ date('Y') }} ProBisa</footer> -->
        </section>
        <section class="login-visual" aria-labelledby="visual-title">
            <div class="login-visual-content">
                <img src="{{ asset('assets/images/auth/latihan.svg') }}" alt="" class="login-illustration">
                <h2 id="visual-title">Belajar, berlatih, berkembang</h2>
                <p>Latihan adaptif untuk memahami materi Proses Bisnis</p>
            </div>
        </section>
    </main>
</body>
</html>
