<nav class="breadcrumbs" aria-label="Breadcrumb">
    <ol>
        <li><a href="{{ route('home') }}">Beranda</a></li>
        @foreach ($breadcrumbs as $crumb)
            <li aria-hidden="true">/</li>
            <li>@if (!empty($crumb['url']))<a href="{{ $crumb['url'] }}">{{ $crumb['label'] }}</a>@else<span aria-current="page">{{ $crumb['label'] }}</span>@endif</li>
        @endforeach
    </ol>
</nav>
