@extends('layouts.main')

@section('content')
    <header class="page-heading"><p class="eyebrow">{{ $gallery->category?->name ?: 'Galeri kegiatan' }} @if($gallery->event_date)· {{ $gallery->event_date->locale('id')->translatedFormat('d F Y') }}@endif</p><h1>{{ $gallery->title }}</h1>@if($gallery->description)<div class="article-body">{!! app(\App\RichTextSanitizer::class)->sanitize($gallery->description) !!}</div>@endif</header>
    @php($photos = $gallery->items->filter(fn ($galleryItem) => $galleryItem->type->value === 'photo' && $galleryItem->media))
    @php($videos = $gallery->items->filter(fn ($galleryItem) => $galleryItem->type->value === 'video'))
    @if($photos->isEmpty() && $videos->isEmpty())
        @include('public.partials.empty', ['title' => 'Album ini belum memiliki foto atau video'])
    @else
        @if($photos->isNotEmpty() && $videos->isNotEmpty())<div class="filter-tabs media-tabs" role="tablist" aria-label="Jenis media"><button class="is-active" type="button" role="tab" aria-selected="true" data-media-tab="photos">Foto ({{ $photos->count() }})</button><button type="button" role="tab" aria-selected="false" data-media-tab="videos">Video ({{ $videos->count() }})</button></div>@endif
        @if ($photos->isNotEmpty())
            <section class="gallery-grid" data-media-panel="photos" aria-label="Foto album" data-lightbox-gallery>
                @foreach ($photos as $photo)
                    @php($photoCaption = $photo->caption ?: ($photo->media->alt_text ?: $gallery->title))
                    <figure class="gallery-tile">
                        <button class="gallery-tile__preview" type="button" data-lightbox-open data-lightbox-src="{{ $photo->media->url('medium') }}" data-lightbox-caption="{{ $photoCaption }}">
                            <img src="{{ $photo->media->url('thumbnail') }}" @if($photo->media->url('webp') !== $photo->media->url()) srcset="{{ $photo->media->url('webp') }} 800w, {{ $photo->media->url('thumbnail') }} 360w" @endif sizes="(max-width: 640px) 50vw, 25vw" alt="{{ $photo->media->alt_text ?: ($photo->caption ?: $gallery->title) }}" width="{{ $photo->media->width ?: 480 }}" height="{{ $photo->media->height ?: 360 }}" loading="lazy">
                        </button>
                        <a class="gallery-tile__download" href="{{ $photo->media->url() }}" download="{{ \Illuminate\Support\Str::slug($gallery->title.'-foto-'.$loop->iteration).'.'.$photo->media->extension }}" aria-label="Unduh foto {{ $loop->iteration }}: {{ $photoCaption }}" title="Unduh foto">
                            <x-icon name="download" size="18" />
                        </a>
                        @if ($photo->caption)
                            <figcaption>{{ $photo->caption }}</figcaption>
                        @endif
                    </figure>
                @endforeach
            </section>
        @endif
        @if($videos->isNotEmpty())<section class="video-grid" data-media-panel="videos" @if($photos->isNotEmpty() && $videos->isNotEmpty()) hidden @endif aria-label="Video album">@foreach($videos as $video)<article class="video-card"><div class="video-frame" data-video-card>@if($video->youtube_id)<button type="button" class="video-poster" data-load-video data-youtube-id="{{ $video->youtube_id }}" aria-label="Putar video: {{ $video->caption ?: $gallery->title }}"><img src="https://i.ytimg.com/vi/{{ $video->youtube_id }}/hqdefault.jpg" alt="" width="480" height="360" loading="lazy"><span><x-icon name="play" size="24" /></span><small>Muat video YouTube</small></button>@else<div class="video-poster"><span><x-icon name="play" size="24" /></span><small>Tautan video tidak tersedia</small></div>@endif</div>@if($video->caption)<p>{{ $video->caption }}</p>@endif</article>@endforeach</section>@endif
        <div class="gallery-share-toolbar">
            @include('public.partials.share', ['title' => $gallery->title, 'canonical' => route('gallery.show', ['slug' => $gallery->slug]), 'compact' => true])
        </div>
    @endif
@endsection
