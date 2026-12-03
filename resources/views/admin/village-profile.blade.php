@extends('admin.layout')
@section('title', 'Profil Desa | Panel Admin')
@section('content')
<div class="admin-breadcrumb"><a href="{{ route('admin.dashboard') }}">Dashboard</a><span aria-hidden="true">›</span><span>Profil Desa</span></div>
<div class="admin-page-heading"><div><p class="eyebrow">Profil & data</p><h1>Profil Desa</h1><p>Perbarui informasi yang dibaca warga pada halaman profil desa.</p></div></div>
<nav class="admin-status-tabs" aria-label="Bagian profil desa">
    @foreach(['history' => 'Sejarah', 'vision-mission' => 'Visi & Misi', 'geography' => 'Geografis', 'demography' => 'Demografi'] as $tab => $label)
        <a href="{{ route('admin.village-profile.edit', ['tab' => $tab]) }}" @if($activeTab === $tab) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>
<form class="admin-card admin-form admin-narrow-form" method="POST" action="{{ route('admin.village-profile.update') }}" data-admin-editor data-draft-key="admin-draft-village-profile-{{ $activeTab }}">
    @csrf @method('PUT')
    <input type="hidden" name="tab" value="{{ $activeTab }}">
    @if($activeTab === 'history')
        <label for="history">Sejarah desa</label>
        <textarea id="history" name="history" rows="16">{{ old('history', $profile->history) }}</textarea>
        <p class="admin-help">Tuliskan sejarah desa dengan urutan yang mudah diikuti. Paragraf dan daftar sederhana akan ditampilkan dengan aman.</p>
    @elseif($activeTab === 'vision-mission')
        <label for="vision">Visi desa</label>
        <textarea id="vision" name="vision" rows="5">{{ old('vision', $profile->vision) }}</textarea>
        <p class="admin-help">Tulis tujuan besar desa dalam kalimat yang ringkas.</p>
        <label for="mission">Misi desa</label>
        <textarea id="mission" name="mission" rows="10">{{ old('mission', $profile->mission) }}</textarea>
        <p class="admin-help">Satu misi per paragraf akan lebih mudah dibaca warga.</p>
    @elseif($activeTab === 'geography')
        <label for="geography_description">Gambaran geografis</label>
        <textarea id="geography_description" name="geography_description" rows="6">{{ old('geography_description', $profile->geography_description) }}</textarea>
        <div class="admin-field"><label for="area_size_ha">Luas wilayah (hektare)</label><input id="area_size_ha" name="area_size_ha" type="number" min="0" step="0.01" value="{{ old('area_size_ha', $profile->area_size_ha) }}"><p class="admin-help">Masukkan angka saja, misalnya 125,50.</p></div>
        <fieldset class="admin-profile-boundaries"><legend>Batas wilayah</legend>
            @foreach(['north' => 'Utara', 'south' => 'Selatan', 'east' => 'Timur', 'west' => 'Barat'] as $direction => $label)
                <div class="admin-field"><label for="boundary_{{ $direction }}">Sebelah {{ strtolower($label) }}</label><input id="boundary_{{ $direction }}" name="boundary_{{ $direction }}" value="{{ old('boundary_'.$direction, $profile->{'boundary_'.$direction}) }}"></div>
            @endforeach
        </fieldset>
        <label for="altitude">Ketinggian dari permukaan laut (meter)</label><input id="altitude" name="altitude" type="number" min="0" step="1" value="{{ old('altitude', $profile->altitude) }}">
        <label for="climate_notes">Iklim dan kondisi alam</label><textarea id="climate_notes" name="climate_notes" rows="4">{{ old('climate_notes', $profile->climate_notes) }}</textarea>
        <label for="boundary_map_media_id">Peta batas desa</label><select id="boundary_map_media_id" name="boundary_map_media_id"><option value="">Belum memilih peta</option>@foreach($maps as $id => $name)<option value="{{ $id }}" @selected((string) old('boundary_map_media_id', $profile->boundary_map_media_id) === (string) $id)>{{ $name }}</option>@endforeach</select>
        <p class="admin-help">Peta harus sudah diunggah ke Pustaka Media.</p>
    @else
        <label for="demography_description">Narasi demografi</label>
        <textarea id="demography_description" name="demography_description" rows="10">{{ old('demography_description', $profile->demography_description) }}</textarea>
        <p class="admin-help">Angka statistik terperinci dikelola melalui menu Statistik Desa.</p>
    @endif
    @error('tab')<p class="admin-field-error" role="alert">{{ $message }}</p>@enderror
    @if($profile->exists)<p class="admin-meta">Terakhir diperbarui {{ $profile->updated_at?->timezone('Asia/Jakarta')->format('d M Y, H.i') }} WIB.</p>@endif
    <div class="admin-save-bar"><span data-draft-saved aria-live="polite">Draf sementara tersimpan di perangkat ini setiap 30 detik.</span><button class="button button--primary" type="submit">Simpan bagian ini</button></div>
</form>
@endsection
