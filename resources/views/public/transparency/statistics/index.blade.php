@extends('layouts.main')

@section('content')
    <header class="page-heading"><p class="eyebrow">Data desa dalam angka</p><h1>{{ $title }}</h1><p>Informasi yang ditampilkan berupa angka agregat, tanpa data individual warga.</p></header>
    <div class="stats-toolbar"><form class="year-picker" method="get" action="{{ route('statistics') }}"><label for="stats-year">Tahun data</label><select id="stats-year" name="tahun"><option value="">Tahun terbaru</option>@foreach($years as $year)<option value="{{ $year }}" @selected((int)$selectedYear === (int)$year)>{{ $year }}</option>@endforeach</select><button class="button button--secondary" type="submit">Tampilkan</button></form><div class="button-row"><a class="button button--secondary" href="{{ route('statistics.csv', $selectedYear ? ['tahun' => $selectedYear] : []) }}">Unduh CSV</a><button class="button button--quiet no-print" type="button" data-print>Cetak halaman</button></div></div>
    @if($categories->isNotEmpty())
        <nav class="stats-anchors" aria-label="Navigasi kategori statistik">@foreach($categories as $category)<a href="#stat-{{ $category->slug }}">{{ $category->name }}</a>@endforeach</nav>
        <div class="stats-grid">
        @foreach($categories as $category)
            @php($rows = $category->items->where('year', $selectedYear)->values())
            @php($chartItems = $category->chart_type->value === 'line' ? $category->items->groupBy('year')->map(fn($items, $year) => ['label' => $year, 'value' => $items->sum('value')])->values() : $rows)
            @php($maxValue = max(1, (float) $chartItems->max('value')))
            <section class="stat-section" id="stat-{{ $category->slug }}" aria-labelledby="heading-{{ $category->slug }}">
                <div class="section-heading"><div><p class="eyebrow">{{ $selectedYear ?: 'Data tersedia' }}</p><h2 id="heading-{{ $category->slug }}">{{ $category->name }}</h2>@if($category->description)<p>{{ $category->description }}</p>@endif</div></div>
                @if($rows->isEmpty())
                    @include('public.partials.empty', ['title' => 'Data kategori ini belum tersedia untuk tahun tersebut'])
                @else
                    @php($colors = ['var(--chart-1)', 'var(--chart-2)', 'var(--chart-3)', 'var(--chart-4)', 'var(--chart-5)', 'var(--chart-6)'])
                    <div class="stat-visual-layout"><div class="chart-visual chart-visual--{{ $category->chart_type->value }}">
                        @if($category->chart_type->value === 'number')
                            <svg viewBox="0 0 420 160" role="img" aria-label="Nilai statistik {{ $category->name }}"><text x="210" y="83" text-anchor="middle" class="chart-number">{{ number_format((float) $rows->sum('value'), 0, ',', '.') }}</text><text x="210" y="122" text-anchor="middle" class="chart-caption">{{ $category->name }} · {{ $selectedYear }}</text></svg>
                        @elseif($category->chart_type->value === 'pie')
                            @php($pieTotal = max(1, (float) $rows->sum('value')))
                            @php($circumference = 402.12)
                            @php($offset = 0)
                            <svg viewBox="0 0 420 190" role="img" aria-label="Diagram lingkaran {{ $category->name }}"><g transform="translate(150 95) rotate(-90)"><circle r="64" fill="none" stroke="var(--surface-alt)" stroke-width="32"/>@foreach($rows as $index => $row)@php($segment = (float)$row->value / $pieTotal * $circumference)<circle r="64" fill="none" stroke="{{ $colors[$index % count($colors)] }}" stroke-width="32" stroke-dasharray="{{ $segment }} {{ $circumference - $segment }}" stroke-dashoffset="-{{ $offset }}"/>@php($offset += $segment)@endforeach</g><text x="150" y="100" text-anchor="middle" class="chart-center">{{ number_format((float)$rows->sum('value'), 0, ',', '.') }}</text>@foreach($rows->take(5) as $index => $row)<rect x="260" y="{{ 35 + ($index * 29) }}" width="12" height="12" fill="{{ $colors[$index % count($colors)] }}"/><text x="280" y="{{ 46 + ($index * 29) }}" class="chart-legend">{{ \Illuminate\Support\Str::limit($row->label, 18) }}</text>@endforeach</svg>
                        @elseif($category->chart_type->value === 'line')
                            @php($coordinates = $chartItems->values()->map(function($row, $index) use($chartItems, $maxValue) { $x = $chartItems->count() > 1 ? 24 + ($index * 372 / ($chartItems->count() - 1)) : 210; $y = 130 - ((float)$row['value'] / $maxValue * 100); return round($x, 1).','.round($y, 1); }))
                            <svg viewBox="0 0 420 170" role="img" aria-label="Tren {{ $category->name }} antar tahun"><polyline points="{{ $coordinates->implode(' ') }}" fill="none" stroke="var(--chart-1)" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>@foreach($chartItems as $index => $row)@php($x = $chartItems->count() > 1 ? 24 + ($index * 372 / ($chartItems->count() - 1)) : 210)@php($y = 130 - ((float)$row['value'] / $maxValue * 100))<circle cx="{{ $x }}" cy="{{ $y }}" r="5" fill="var(--chart-2)"/><text x="{{ $x }}" y="158" text-anchor="middle" class="chart-label">{{ $row['label'] }}</text>@endforeach</svg>
                        @else
                            <svg viewBox="0 0 520 {{ max(130, count($rows) * 38 + 30) }}" role="img" aria-label="Grafik batang {{ $category->name }}">@foreach($rows as $index => $row)@php($y = 12 + $index * 38)@php($barWidth = 340 * ((float)$row->value / $maxValue))<text x="0" y="{{ $y + 18 }}" class="chart-label">{{ \Illuminate\Support\Str::limit($row->label, 18) }}</text><rect x="150" y="{{ $y }}" width="{{ $barWidth }}" height="24" rx="6" fill="{{ $colors[$index % count($colors)] }}"/><text x="{{ 160 + $barWidth }}" y="{{ $y + 18 }}" class="chart-label">{{ number_format((float)$row->value, 0, ',', '.') }}</text>@endforeach</svg>
                        @endif
                    </div><button class="button button--quiet no-print" type="button" data-download-chart>Unduh gambar grafik (SVG)</button></div>
                    <div class="responsive-table"><table class="data-table"><caption>{{ $category->name }} · {{ $selectedYear }}</caption><thead><tr><th scope="col">Data</th><th scope="col" class="numeric">Jumlah</th><th scope="col">Visual</th></tr></thead><tbody>@foreach($rows as $row)<tr><th scope="row">{{ $row->label }}</th><td class="numeric">{{ number_format((float)$row->value, 0, ',', '.') }}</td><td><progress class="inline-bar inline-bar--{{ in_array($category->chart_type->value, ['bar', 'pie'], true) ? $loop->index % count($colors) : ($category->chart_type->value === 'line' ? 1 : 0) }}" max="100" value="{{ min(100, (float)$row->value / $maxValue * 100) }}" aria-label="{{ $row->label }}: {{ number_format((float)$row->value, 0, ',', '.') }}"></progress></td></tr>@endforeach</tbody></table></div>
                @endif
            </section>
        @endforeach
        </div>
        <p class="muted">Sumber data: Pemerintah Desa Pandanwangi. Pembaruan terakhir: {{ $updatedAt ? \Illuminate\Support\Carbon::parse($updatedAt)->locale('id')->translatedFormat('d F Y') : 'belum diinformasikan' }}.</p>
    @else
        @include('public.partials.empty', ['title' => 'Statistik desa belum tersedia', 'message' => 'Data agregat akan ditampilkan setelah tersedia.'])
    @endif
@endsection
