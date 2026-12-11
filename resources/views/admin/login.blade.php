<!DOCTYPE html>
<html lang="id"><head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow"><meta name="theme-color" content="#0B2F1E"><title>Masuk Admin | Desa Pandanwangi</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head><body class="admin-login-page">
    <main class="admin-login-card">
        <a class="admin-brand admin-brand--login" href="{{ route('home') }}"><img class="admin-brand__logo" src="{{ asset('images/lambang-kabupaten-jombang.png') }}" alt="Lambang Kabupaten Jombang" width="48" height="48"><span><strong>Desa Pandanwangi</strong><small>Panel Admin</small></span></a>
        <h1>Selamat datang</h1><p>Masuk untuk mengelola informasi website desa.</p>
        @if(session('status'))<div class="admin-alert admin-alert--success" role="status">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="admin-alert admin-alert--danger" role="alert">{{ $errors->first() }}</div>@endif
        <form method="POST" action="{{ route('admin.login.store') }}" class="admin-form" data-login-form>
            @csrf
            <label for="identity">Nama pengguna atau email</label>
            <input id="identity" name="identity" type="text" autocomplete="username" required autofocus value="{{ old('identity') }}">
            <label for="password">Kata sandi</label>
            <div class="password-field"><input id="password" name="password" type="password" autocomplete="current-password" required><button type="button" class="button button--ghost" data-reveal-password aria-label="Tampilkan kata sandi">Lihat</button></div>
            @if((int) session('admin.login.failures', 0) >= 3 && session('admin.login.challenge'))
                <label for="captcha_answer">Pemeriksaan sederhana: {{ session('admin.login.challenge.left') }} + {{ session('admin.login.challenge.right') }} = ?</label>
                <input id="captcha_answer" name="captcha_answer" inputmode="numeric" type="number" required>
            @endif
            <button type="submit" class="button button--primary button--lg">Masuk</button>
        </form>
        <a href="{{ route('admin.password.forgot') }}">Lupa kata sandi?</a>
    </main>
</body></html>
