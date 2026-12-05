@extends('admin.layout')
@section('title', 'Profil Saya | Panel Admin')
@section('content')
<div class="admin-breadcrumb"><a href="{{ route('admin.dashboard') }}">Dashboard</a><span aria-hidden="true">›</span><span>Profil Saya</span></div><div class="admin-page-heading"><div><p class="eyebrow">Akun Anda</p><h1>Profil Saya</h1><p>Perbarui nama dan email yang digunakan di panel.</p></div></div>
<form class="admin-card admin-form admin-narrow-form" method="POST" action="{{ route('admin.profile.update') }}">@csrf @method('PUT')<label for="name">Nama lengkap</label><input id="name" name="name" value="{{ old('name', $user->name) }}" autocomplete="name" required><label for="email">Email</label><input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" autocomplete="email" required><label for="profile-username">Nama pengguna</label><input id="profile-username" value="{{ $user->username }}" disabled><label for="profile-role">Peran</label><input id="profile-role" value="{{ $user->roleLabel() }}" disabled><button class="button button--primary" type="submit">Simpan profil</button><a href="{{ route('admin.password.edit') }}">Ganti kata sandi</a></form>
@endsection
