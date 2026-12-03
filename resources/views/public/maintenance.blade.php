<div>
    <!-- Breathing in, I calm body and mind. Breathing out, I smile. - Thich Nhat Hanh -->
</div>
@extends('public.layout')

@section('meta_description', 'Website desa sedang dalam pemeliharaan.')

@section('content')
    <section class="container-shell section-spacing" aria-labelledby="maintenance-title">
        <div class="public-maintenance-card">
            <p class="eyebrow">Informasi website</p>
            <h1 id="maintenance-title">Sedang dalam perbaikan</h1>
            <p>Website Desa {{ $settings['village_name'] ?? 'Pandanwangi' }} sedang diperbarui. Silakan coba kembali beberapa saat lagi.</p>
        </div>
    </section>
@endsection
