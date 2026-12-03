@extends('admin.layout')
@section('title', ($firstLogin ? 'Ganti Kata Sandi Awal' : 'Ganti Kata Sandi').' | Panel Admin')
@section('content')
<div class="admin-page-heading"><div><p class="eyebrow">Keamanan akun</p><h1>{{ $firstLogin ? 'Ganti kata sandi awal' : 'Ganti kata sandi' }}</h1><p>{{ $firstLogin ? 'Sebelum mengelola website, buat kata sandi pribadi yang hanya Anda ketahui.' : 'Gunakan kata sandi minimal 10 karakter.' }}</p></div></div>
<form class="admin-card admin-form admin-narrow-form" method="POST" action="{{ $firstLogin ? route('admin.password.first.update') : route('admin.password.update') }}">@csrf @method('PUT')
    @unless($firstLogin)<label for="current_password">Kata sandi lama</label><input id="current_password" name="current_password" type="password" autocomplete="current-password" required>@endunless
    <label for="password">Kata sandi baru</label><input id="password" name="password" type="password" autocomplete="new-password" minlength="10" required data-strength-password><small data-password-strength aria-live="polite">Gunakan minimal 10 karakter, campuran huruf dan angka.</small>
    <label for="password_confirmation">Ulangi kata sandi baru</label><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="10" required>
    <button class="button button--primary" type="submit">Simpan kata sandi</button>
</form>
@endsection
