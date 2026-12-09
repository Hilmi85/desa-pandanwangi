<header class="profile-hero" aria-labelledby="profile-page-title">
    <p class="profile-hero__eyebrow"><x-icon name="landmark" size="16" /> Profil Desa Pandanwangi</p>
    <h1 id="profile-page-title">{{ $title }}</h1>
    @if (filled($subtitle ?? null))
        <p class="profile-hero__subtitle">{{ $subtitle }}</p>
    @endif
</header>
