<div class="empty-state" role="status">
    <span class="empty-state__icon"><x-icon :name="$icon ?? 'search'" size="28" /></span>
    <h2>{{ $title ?? 'Informasi belum tersedia' }}</h2>
    <p>{{ $message ?? 'Silakan kembali lagi nanti untuk melihat informasi terbaru.' }}</p>
    @if (!empty($actionUrl))<a class="button button--secondary" href="{{ $actionUrl }}">{{ $actionLabel ?? 'Jelajahi informasi' }}</a>@endif
</div>
