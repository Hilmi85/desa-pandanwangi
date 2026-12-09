<?php

namespace App\Http\Controllers;

use App\CategoryType;
use App\Models\BudgetItem;
use App\Models\BudgetYear;
use App\Models\Category;
use App\Models\Document;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\Post;
use App\Models\Potential;
use App\Models\Service;
use App\Models\StatisticCategory;
use App\Models\StatisticItem;
use App\Models\Tag;
use App\PostType;
use App\PotentialType;
use App\PublicSiteData;
use App\RichTextSanitizer;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicContentController extends BasePublicController
{
    public function listing(Request $request, string $module): View
    {
        $definitions = [
            'berita' => ['title' => 'Berita Desa', 'description' => 'Kabar dan kegiatan Desa Pandanwangi.', 'route' => 'news.index', 'categoryType' => CategoryType::Post->value],
            'pengumuman' => ['title' => 'Pengumuman', 'description' => 'Pemberitahuan resmi untuk masyarakat.', 'route' => 'announcements.index', 'categoryType' => CategoryType::Announcement->value],
            'agenda' => ['title' => 'Agenda Kegiatan', 'description' => 'Jadwal kegiatan Desa Pandanwangi.', 'route' => 'agenda.index', 'categoryType' => null],
            'layanan' => ['title' => 'Informasi Layanan', 'description' => 'Persyaratan, prosedur, perkiraan waktu, dan biaya layanan.', 'route' => 'services.index', 'categoryType' => CategoryType::Service->value],
            'potensi' => ['title' => 'Potensi Desa', 'description' => 'Jelajahi UMKM, wisata, dan produk Desa Pandanwangi.', 'route' => 'potentials.index', 'categoryType' => CategoryType::Potential->value],
        ];
        abort_unless(isset($definitions[$module]), 404);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'kategori' => ['nullable', 'string', 'max:100'],
            'urutan' => ['nullable', Rule::in(['terbaru', 'terlama', 'terpopuler'])],
            'tag' => ['nullable', 'string', 'max:100'],
            'arsip' => ['nullable', Rule::in(['0', '1'])],
            'bulan' => ['nullable', 'string', 'max:7', 'regex:/^\d{4}-\d{2}$/'],
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'status' => ['nullable', Rule::in(['akan-datang', 'berlangsung', 'selesai', 'semua'])],
            'tipe' => ['nullable', Rule::in(array_column(PotentialType::cases(), 'value'))],
        ], [
            'q.string' => 'Kata pencarian harus berupa teks.',
            'q.max' => 'Kata pencarian maksimal 100 karakter.',
            'kategori.string' => 'Kategori yang dipilih tidak valid.',
            'kategori.max' => 'Nama kategori terlalu panjang.',
            'urutan.in' => 'Pilihan urutan tidak tersedia.',
            'tag.string' => 'Tag yang dipilih tidak valid.',
            'tag.max' => 'Nama tag terlalu panjang.',
            'arsip.in' => 'Pilihan arsip tidak valid.',
            'bulan.regex' => 'Bulan harus menggunakan format tahun-bulan.',
            'tanggal.date_format' => 'Tanggal harus menggunakan format tahun-bulan-hari.',
            'status.in' => 'Status agenda yang dipilih tidak tersedia.',
            'tipe.in' => 'Jenis potensi yang dipilih tidak tersedia.',
        ]);

        $definition = $definitions[$module];
        $term = trim((string) ($filters['q'] ?? ''));
        $categorySlug = trim((string) ($filters['kategori'] ?? ''));
        $sort = in_array($filters['urutan'] ?? null, ['terbaru', 'terlama', 'terpopuler'], true)
            ? $filters['urutan']
            : 'terbaru';
        $categories = $definition['categoryType']
            ? Category::query()->where('type', $definition['categoryType'])->where('is_active', true)->orderBy('sort_order')->get()
            : collect();
        $items = collect();
        $popular = collect();
        $popularTags = collect();
        $calendarDays = [];
        $month = null;
        $monthTitle = null;
        $selectedDate = null;
        $openingStatus = null;

        if (in_array($module, ['berita', 'pengumuman'], true)) {
            $type = $module === 'berita' ? PostType::News->value : PostType::Announcement->value;
            $query = Post::query()->published()->where('type', $type)->with(['category', 'thumbnail', 'author', 'tags']);

            if ($term !== '') {
                $query->where('title', 'like', '%'.$term.'%');
            }

            if ($categorySlug !== '') {
                $query->whereHas('category', static fn ($category) => $category->where('slug', $categorySlug));
            }

            if ($module === 'pengumuman') {
                $archive = ($filters['arsip'] ?? null) === '1';
                $query->where(static function ($query) use ($archive): void {
                    $archive
                        ? $query->whereNotNull('expired_at')->where('expired_at', '<', now())
                        : $query->whereNull('expired_at')->orWhere('expired_at', '>=', now());
                });
            }

            $tagSlug = trim((string) ($filters['tag'] ?? ''));

            if ($tagSlug !== '') {
                $query->whereHas('tags', static fn ($tag) => $tag->where('slug', $tagSlug));
            }

            if ($module === 'pengumuman') {
                $query->orderByDesc('is_pinned');
            }

            $query = match ($sort) {
                'terpopuler' => $query->orderByDesc('views_count')->orderByDesc('published_at'),
                'terlama' => $query->orderBy('published_at'),
                default => $query->orderByDesc('published_at'),
            };

            $items = $query->paginate(9)->withQueryString();

            if ($module === 'berita') {
                $popular = Post::query()->published()->where('type', PostType::News->value)
                    ->with('category')->orderByDesc('views_count')->orderByDesc('published_at')->limit(5)->get();
                $popularTags = Tag::query()
                    ->withCount(['posts' => static fn ($posts) => $posts->published()->where('type', PostType::News->value)])
                    ->orderByDesc('posts_count')->limit(8)->get()->filter(static fn ($tag) => $tag->posts_count > 0)->values();
            }
        } elseif ($module === 'agenda') {
            $month = $this->requestedMonth($filters['bulan'] ?? null);
            $monthTitle = $month->locale('id')->translatedFormat('F Y');
            $requestedDate = $filters['tanggal'] ?? null;
            $selectedDate = null;
            if (is_string($requestedDate) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $requestedDate, $dateParts)
                && checkdate((int) $dateParts[2], (int) $dateParts[3], (int) $dateParts[1])) {
                $selectedDate = $requestedDate;
            }
            $state = $filters['status'] ?? 'akan-datang';
            if (! in_array($state, ['akan-datang', 'berlangsung', 'selesai', 'semua'], true)) {
                $state = 'akan-datang';
            }

            $query = Event::query()->published()->with('thumbnail');
            if ($term !== '') {
                $query->where('title', 'like', '%'.$term.'%');
            }
            if ($selectedDate) {
                $query->whereDate('start_at', $selectedDate);
            }

            $query->when($state === 'akan-datang', static fn ($q) => $q->where('start_at', '>', now()))
                ->when($state === 'berlangsung', static fn ($q) => $q->where('start_at', '<=', now())->where(static fn ($end) => $end->where('end_at', '>=', now())->orWhere(static fn ($allDayOrSingleTime) => $allDayOrSingleTime->whereNull('end_at')->whereDate('start_at', now()->toDateString()))))
                ->when($state === 'selesai', static fn ($q) => $q->where(static fn ($end) => $end->where('end_at', '<', now())->orWhere(static fn ($singleTime) => $singleTime->whereNull('end_at')->whereDate('start_at', '<', now()->toDateString()))));

            $items = $query->orderBy('start_at')->paginate(9)->withQueryString();
            $monthEvents = Event::query()->published()->whereBetween('start_at', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])->get();
            $eventsByDay = $monthEvents->groupBy(static fn (Event $event): string => $event->start_at->toDateString());
            $firstCalendarDay = $month->copy()->startOfMonth()->startOfWeek(Carbon::MONDAY);

            for ($day = 0; $day < 42; $day++) {
                $date = $firstCalendarDay->copy()->addDays($day);
                $calendarDays[] = [
                    'date' => $date,
                    'inMonth' => $date->month === $month->month,
                    'events' => $eventsByDay->get($date->toDateString(), collect()),
                ];
            }
        } elseif ($module === 'layanan') {
            $query = Service::query()->published()->with('category');
            if ($term !== '') {
                $query->where(static fn ($q) => $q->where('name', 'like', '%'.$term.'%')->orWhere('short_description', 'like', '%'.$term.'%'));
            }
            if ($categorySlug !== '') {
                $query->whereHas('category', static fn ($category) => $category->where('slug', $categorySlug));
            }
            $items = $query->orderBy('sort_order')->orderBy('name')->paginate(12)->withQueryString();
            $settings = app(PublicSiteData::class)->layoutData()['settings'];
            $hours = is_array($settings['service_hours'] ?? null) ? $settings['service_hours'] : [];
            $openingStatus = $this->openingStatus($hours);
        } else {
            $query = Potential::query()->published()->with(['category', 'coverMedia']);
            $type = $filters['tipe'] ?? null;
            if (in_array($type, array_column(PotentialType::cases(), 'value'), true)) {
                $query->where('type', $type);
            }
            if ($term !== '') {
                $query->where(static fn ($q) => $q->where('name', 'like', '%'.$term.'%')->orWhere('description', 'like', '%'.$term.'%'));
            }
            if ($categorySlug !== '') {
                $query->whereHas('category', static fn ($category) => $category->where('slug', $categorySlug));
            }
            $items = match ($sort) {
                'terpopuler' => $query->orderByDesc('views_count')->orderBy('name')->paginate(12)->withQueryString(),
                'terlama' => $query->orderBy('name')->paginate(12)->withQueryString(),
                default => $query->orderByDesc('is_featured')->orderByDesc('updated_at')->paginate(12)->withQueryString(),
            };
        }

        $view = match ($module) {
            'berita' => 'public.information.news.index',
            'pengumuman' => 'public.information.announcements.index',
            'agenda' => 'public.information.agenda.index',
            'layanan' => 'public.services.information.index',
            'potensi' => 'public.services.potentials.index',
            default => abort(404),
        };

        return view($view, [
            'module' => $module,
            'definition' => $definition,
            'title' => $definition['title'],
            'metaTitle' => $definition['title'].' | Desa Pandanwangi',
            'metaDescription' => $definition['description'],
            'routeName' => $definition['route'],
            'items' => $items,
            'categories' => $categories,
            'query' => $term,
            'selectedCategory' => $categorySlug,
            'sort' => $sort,
            'popular' => $popular,
            'popularTags' => $popularTags,
            'calendarDays' => $calendarDays,
            'month' => $month,
            'monthTitle' => $monthTitle,
            'selectedDate' => $selectedDate,
            'openingStatus' => $openingStatus,
            'breadcrumbs' => [['label' => $definition['title']]],
        ]);
    }

    private function requestedMonth(mixed $value): Carbon
    {
        if (is_string($value) && preg_match('/^\d{4}-\d{2}$/', $value)) {
            try {
                return Carbon::createFromFormat('!Y-m', $value)->startOfMonth();
            } catch (\Throwable) {
                // Fall through to the current month.
            }
        }

        return now()->startOfMonth();
    }

    private function openingStatus(array $hours): array
    {
        $day = strtolower(now()->locale('id')->translatedFormat('l'));
        $keys = match ($day) {
            'selasa' => ['tuesday', 'selasa'], 'rabu' => ['wednesday', 'rabu'],
            'kamis' => ['thursday', 'kamis'], 'jumat' => ['friday', 'jumat'],
            'sabtu' => ['saturday', 'sabtu'], 'minggu' => ['sunday', 'minggu'],
            default => ['monday', 'senin'],
        };
        $today = [];
        foreach ($keys as $key) {
            if (isset($hours[$key]) && is_array($hours[$key])) {
                $today = $hours[$key];
                break;
            }
        }
        $open = $today['open'] ?? $today['start'] ?? null;
        $close = $today['close'] ?? $today['end'] ?? null;
        $isOpen = ! ($today['closed'] ?? false) && is_string($open) && is_string($close)
            && now()->format('H:i') >= $open && now()->format('H:i') <= $close;

        return ['today' => $today, 'isOpen' => $isOpen, 'label' => $isOpen ? 'Kantor sedang buka' : 'Kantor sedang tutup'];
    }

    public function detail(string $module, string $slug): View
    {
        $settings = app(PublicSiteData::class)->layoutData()['settings'];
        $richText = app(RichTextSanitizer::class);

        if (in_array($module, ['berita', 'pengumuman'], true)) {
            $type = $module === 'berita' ? PostType::News->value : PostType::Announcement->value;
            $post = Post::query()->published()->where('type', $type)
                ->with(['category', 'thumbnail', 'author', 'tags'])->where('slug', $slug)->firstOrFail();
            $post->recordSessionView();
            request()->attributes->set('public_content_type', 'post');
            request()->attributes->set('public_content_id', $post->id);

            $relatedQuery = Post::query()->published()->where('type', $type)->whereKeyNot($post->id)
                ->with(['category', 'thumbnail']);
            if ($post->category_id) {
                $relatedQuery->where('category_id', $post->category_id);
            } elseif ($post->tags->isNotEmpty()) {
                $relatedQuery->whereHas('tags', static fn ($tags) => $tags->whereIn('tags.id', $post->tags->modelKeys()));
            }
            $related = $relatedQuery->orderByDesc('published_at')->limit(3)->get();
            $previous = Post::query()->published()->where('type', $type)->where('published_at', '<', $post->published_at)
                ->orderByDesc('published_at')->first();
            $next = Post::query()->published()->where('type', $type)->where('published_at', '>', $post->published_at)
                ->orderBy('published_at')->first();
            $label = $module === 'berita' ? 'Berita' : 'Pengumuman';
            $jsonLd = [[
                '@context' => 'https://schema.org',
                '@type' => 'NewsArticle',
                'headline' => $post->title,
                'datePublished' => $post->published_at?->toIso8601String(),
                'dateModified' => $post->updated_at?->toIso8601String(),
                'author' => $post->author ? ['@type' => 'Person', 'name' => $post->author->name] : null,
                'image' => $post->thumbnail?->url('medium'),
                'articleBody' => Str::limit(strip_tags($post->content), 500),
                'mainEntityOfPage' => route($module === 'berita' ? 'news.show' : 'announcements.show', ['slug' => $post->slug]),
            ]];

            $detailView = $module === 'berita' ? 'public.information.news.show' : 'public.information.announcements.show';

            return view($detailView, [
                'kind' => $module === 'berita' ? 'post' : 'announcement',
                'item' => $post,
                'title' => $post->title,
                'metaTitle' => $post->meta_title ?: $post->title,
                'metaDescription' => $post->meta_description ?: Str::limit(strip_tags($post->excerpt ?: $post->content), 160),
                'canonical' => route($module === 'berita' ? 'news.show' : 'announcements.show', ['slug' => $post->slug]),
                'label' => $label,
                'related' => $related,
                'previous' => $previous,
                'next' => $next,
                'readingMinutes' => max(1, (int) ceil(str_word_count(strip_tags($post->content)) / 200)),
                'richText' => $richText,
                'jsonLd' => $jsonLd,
                'settings' => $settings,
                'breadcrumbs' => [['label' => $label, 'url' => route($module === 'berita' ? 'news.index' : 'announcements.index')], ['label' => $post->title]],
            ]);
        }

        if ($module === 'agenda') {
            $event = Event::query()->published()->with('thumbnail')->where('slug', $slug)->firstOrFail();
            $event->recordSessionView();
            request()->attributes->set('public_content_type', 'event');
            request()->attributes->set('public_content_id', $event->id);
            $jsonLd = [[
                '@context' => 'https://schema.org',
                '@type' => 'Event',
                'name' => $event->title,
                'startDate' => $event->start_at?->toIso8601String(),
                'endDate' => $event->end_at?->toIso8601String(),
                'eventStatus' => 'https://schema.org/EventScheduled',
                'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
                'location' => ['@type' => 'Place', 'name' => $event->location_name],
                'description' => Str::limit(strip_tags($event->description), 500),
                'image' => $event->thumbnail?->url('medium'),
                'url' => route('agenda.show', ['slug' => $event->slug]),
            ]];

            return view('public.information.agenda.show', [
                'kind' => 'event',
                'item' => $event,
                'title' => $event->title,
                'metaTitle' => $event->meta_title ?: $event->title,
                'metaDescription' => $event->meta_description ?: Str::limit(strip_tags($event->description), 160),
                'canonical' => route('agenda.show', ['slug' => $event->slug]),
                'label' => 'Agenda',
                'related' => Event::query()->published()->whereKeyNot($event->id)->where('start_at', '>=', now())->with('thumbnail')->orderBy('start_at')->limit(3)->get(),
                'richText' => $richText,
                'jsonLd' => $jsonLd,
                'settings' => $settings,
                'breadcrumbs' => [['label' => 'Agenda', 'url' => route('agenda.index')], ['label' => $event->title]],
            ]);
        }

        if ($module === 'layanan') {
            $service = Service::query()->published()->with(['category', 'formMedia', 'requirements', 'steps'])
                ->where('slug', $slug)->firstOrFail();
            $service->recordSessionView();
            request()->attributes->set('public_content_type', 'service');
            request()->attributes->set('public_content_id', $service->id);
            $hours = is_array($settings['service_hours'] ?? null) ? $settings['service_hours'] : [];
            $whatsappMessage = str_replace('{service_name}', $service->name, $service->whatsapp_template ?: ($settings['whatsapp_default_message'] ?? 'Halo, saya ingin bertanya tentang layanan {service_name}.'));

            return view('public.services.information.show', [
                'kind' => 'service', 'item' => $service, 'title' => $service->name,
                'metaTitle' => $service->name.' | Informasi Layanan',
                'metaDescription' => Str::limit(strip_tags($service->short_description ?: $service->description), 160),
                'canonical' => route('services.show', ['slug' => $service->slug]),
                'label' => 'Informasi Layanan', 'related' => Service::query()->published()->whereKeyNot($service->id)
                    ->when($service->category_id, static fn ($query) => $query->where('category_id', $service->category_id))
                    ->with('category')->orderBy('sort_order')->limit(3)->get(),
                'hoursStatus' => $this->openingStatus($hours), 'settings' => $settings, 'richText' => $richText,
                'whatsappMessage' => $whatsappMessage,
                'breadcrumbs' => [['label' => 'Informasi Layanan', 'url' => route('services.index')], ['label' => $service->name]],
            ]);
        }

        if ($module === 'potensi') {
            $potential = Potential::query()->published()->with(['category', 'coverMedia', 'images.media'])
                ->where('slug', $slug)->firstOrFail();
            $potential->recordSessionView();
            request()->attributes->set('public_content_type', 'potential');
            request()->attributes->set('public_content_id', $potential->id);

            return view('public.services.potentials.show', [
                'kind' => 'potential', 'item' => $potential, 'title' => $potential->name,
                'metaTitle' => $potential->meta_title ?: $potential->name,
                'metaDescription' => $potential->meta_description ?: Str::limit(strip_tags($potential->description), 160),
                'canonical' => route('potentials.show', ['slug' => $potential->slug]),
                'label' => 'Potensi Desa', 'related' => Potential::query()->published()->whereKeyNot($potential->id)
                    ->when($potential->category_id, static fn ($query) => $query->where('category_id', $potential->category_id))
                    ->with(['coverMedia', 'category'])->orderByDesc('updated_at')->limit(3)->get(),
                'settings' => $settings, 'richText' => $richText,
                'breadcrumbs' => [['label' => 'Potensi Desa', 'url' => route('potentials.index')], ['label' => $potential->name]],
            ]);
        }

        abort(404);
    }

    public function gallery(Request $request): View
    {
        $query = Gallery::query()->published()->with(['category', 'coverMedia'])->withCount('items');
        $filters = $request->validate([
            'kategori' => ['nullable', 'string', 'max:100'],
            'tahun' => ['nullable', 'integer', 'between:1900,2200'],
            'q' => ['nullable', 'string', 'max:100'],
        ], [
            'kategori.string' => 'Kategori yang dipilih tidak valid.',
            'tahun.integer' => 'Tahun harus berupa angka.',
            'q.string' => 'Kata pencarian harus berupa teks.',
            'q.max' => 'Kata pencarian maksimal 100 karakter.',
        ]);
        $category = trim((string) ($filters['kategori'] ?? ''));
        $year = (int) ($filters['tahun'] ?? 0);
        $term = trim((string) ($filters['q'] ?? ''));

        if ($category !== '') {
            $query->whereHas('category', static fn ($categories) => $categories->where('slug', $category));
        }
        if ($year >= 1900 && $year <= 2200) {
            $query->whereYear('event_date', $year);
        }
        if ($term !== '') {
            $query->where('title', 'like', '%'.$term.'%');
        }

        $categories = Category::query()->where('type', CategoryType::Gallery->value)->where('is_active', true)->orderBy('sort_order')->get();
        $years = Gallery::query()->published()->whereNotNull('event_date')->get(['event_date'])
            ->map(static fn (Gallery $gallery): int => $gallery->event_date->year)->unique()->sortDesc()->values();

        return view('public.information.gallery.index', [
            'title' => 'Galeri Desa', 'metaTitle' => 'Galeri Desa Pandanwangi',
            'metaDescription' => 'Album foto dan video kegiatan Desa Pandanwangi.',
            'albums' => $query->orderByDesc('event_date')->orderByDesc('published_at')->paginate(12)->withQueryString(),
            'categories' => $categories, 'years' => $years, 'selectedCategory' => $category,
            'selectedYear' => $year ?: null, 'query' => $term,
            'breadcrumbs' => [['label' => 'Galeri']],
        ]);
    }

    public function galleryDetail(string $slug): View
    {
        $gallery = Gallery::query()->published()->with(['category', 'coverMedia', 'items.media'])
            ->where('slug', $slug)->firstOrFail();
        $gallery->items->each(function ($item): void {
            $item->setAttribute('youtube_id', $this->youtubeVideoId($item->video_url));
        });
        $gallery->recordSessionView();
        request()->attributes->set('public_content_type', 'gallery');
        request()->attributes->set('public_content_id', $gallery->id);

        return view('public.information.gallery.show', [
            'gallery' => $gallery,
            'title' => $gallery->title,
            'metaTitle' => $gallery->title.' | Galeri Desa',
            'metaDescription' => Str::limit(strip_tags((string) $gallery->description), 160),
            'breadcrumbs' => [['label' => 'Galeri', 'url' => route('gallery.index')], ['label' => $gallery->title]],
        ]);
    }

    private function youtubeVideoId(?string $url): ?string
    {
        if (! is_string($url) || ! filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        if (! in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be', 'www.youtu.be'], true)) {
            return null;
        }

        $path = (string) parse_url($url, PHP_URL_PATH);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
        $id = $host === 'youtu.be' || $host === 'www.youtu.be'
            ? trim($path, '/')
            : (string) ($query['v'] ?? '');

        if ($id === '' && preg_match('~/(?:embed|shorts)/([^/?]+)~', $path, $matches)) {
            $id = $matches[1];
        }

        return preg_match('/^[A-Za-z0-9_-]{11}$/', $id) ? $id : null;
    }

    public function transparency(): View
    {
        $years = BudgetYear::query()->where('status', 'published')->orderByDesc('year')->get();
        $latestYear = $years->first();

        return view('public.transparency.overview.index', [
            'title' => 'Transparansi Desa',
            'metaTitle' => 'Transparansi Desa Pandanwangi',
            'metaDescription' => 'APBDes, realisasi anggaran, dan dokumen publik Desa Pandanwangi.',
            'years' => $years,
            'latestYear' => $latestYear,
            'documents' => Document::query()->published()->with(['category', 'fileMedia'])
                ->orderByDesc('year')->orderByDesc('published_at')->limit(5)->get(),
            'breadcrumbs' => [['label' => 'Transparansi']],
        ]);
    }

    public function budget(Request $request, ?int $year = null): View
    {
        $filters = $request->validate([
            'tahun' => ['nullable', 'integer', 'between:1900,2200'],
        ], ['tahun.integer' => 'Tahun harus berupa angka.']);
        $years = BudgetYear::query()->where('status', 'published')->orderByDesc('year')->get();
        $year = $year ?: (int) ($filters['tahun'] ?? 0);
        $budgetYear = $year
            ? $years->firstWhere('year', $year)
            : $years->first();
        if (! $budgetYear) {
            abort_if($year > 0, 404);

            return view('public.transparency.budget.index', [
                'title' => 'APBDes',
                'metaTitle' => 'APBDes | Transparansi Desa Pandanwangi',
                'metaDescription' => 'Informasi anggaran dan realisasi APBDes Desa Pandanwangi.',
                'years' => $years,
                'budgetYear' => null,
                'breadcrumbs' => [['label' => 'Transparansi', 'url' => route('transparency.index')], ['label' => 'APBDes']],
            ]);
        }

        $items = BudgetItem::query()->where('budget_year_id', $budgetYear->id)
            ->orderBy('type')->orderBy('sort_order')->orderBy('id')->get();
        $byParent = $items->groupBy('parent_id');
        $tree = $this->budgetTree($byParent, null);
        $totals = collect(['income', 'expense', 'financing'])->mapWithKeys(function (string $type) use ($items): array {
            $typed = $items->filter(static fn (BudgetItem $item): bool => $item->type->value === $type);
            $leaves = $typed->filter(static fn (BudgetItem $item): bool => ! $typed->contains('parent_id', $item->id));
            $source = $leaves->isNotEmpty() ? $leaves : $typed;

            return [$type => [
                'budget' => (float) $source->sum('budget_amount'),
                'realization' => (float) $source->sum('realization_amount'),
            ]];
        })->all();
        $incomeItems = collect($tree)->filter(static fn (array $row): bool => $row['item']->type->value === 'income')
            ->map(static fn (array $row): array => ['label' => $row['item']->name, 'value' => $row['item']->budget_amount]);
        $expenseItems = collect($tree)->filter(static fn (array $row): bool => $row['item']->type->value === 'expense')
            ->map(static fn (array $row): array => ['label' => $row['item']->name, 'value' => $row['item']->budget_amount]);
        $linkedDocuments = Document::query()->published()->with('fileMedia')->where('year', $budgetYear->year)
            ->whereHas('category', static fn ($query) => $query->where('slug', 'apbdes'))
            ->orderByDesc('published_at')->get();

        return view('public.transparency.budget.index', [
            'title' => $budgetYear->title,
            'metaTitle' => $budgetYear->title.' | Transparansi Desa Pandanwangi',
            'metaDescription' => 'Rincian anggaran dan realisasi APBDes '.$budgetYear->year.'.',
            'years' => $years,
            'budgetYear' => $budgetYear,
            'items' => $items,
            'tree' => $tree,
            'totals' => $totals,
            'surplus' => $totals['income']['budget'] - $totals['expense']['budget'],
            'incomeItems' => $incomeItems,
            'expenseItems' => $expenseItems,
            'linkedDocuments' => $linkedDocuments,
            'breadcrumbs' => [['label' => 'Transparansi', 'url' => route('transparency.index')], ['label' => 'APBDes '.$budgetYear->year]],
        ]);
    }

    /** @return array<int, array{item: BudgetItem, children: array}> */
    private function budgetTree(Collection $byParent, ?int $parentId): array
    {
        return ($byParent->get($parentId) ?? collect())->map(fn (BudgetItem $item): array => [
            'item' => $item,
            'children' => $this->budgetTree($byParent, $item->id),
        ])->all();
    }

    public function documents(Request $request): View
    {
        $query = Document::query()->published()->with(['category', 'fileMedia']);
        $filters = $request->validate([
            'kategori' => ['nullable', 'string', 'max:100'],
            'tahun' => ['nullable', 'integer', 'between:1900,2200'],
            'q' => ['nullable', 'string', 'max:100'],
        ], [
            'kategori.string' => 'Kategori yang dipilih tidak valid.',
            'tahun.integer' => 'Tahun harus berupa angka.',
            'q.string' => 'Kata pencarian harus berupa teks.',
            'q.max' => 'Kata pencarian maksimal 100 karakter.',
        ]);
        $category = trim((string) ($filters['kategori'] ?? ''));
        $year = (int) ($filters['tahun'] ?? 0);
        $term = trim((string) ($filters['q'] ?? ''));

        if ($category !== '') {
            $query->whereHas('category', static fn ($categories) => $categories->where('slug', $category));
        }
        if ($year >= 1900 && $year <= 2200) {
            $query->where('year', $year);
        }
        if ($term !== '') {
            $query->where(static fn ($documents) => $documents->where('title', 'like', '%'.$term.'%')->orWhere('document_number', 'like', '%'.$term.'%'));
        }
        $categories = Category::query()->where('type', CategoryType::Document->value)->where('is_active', true)->orderBy('sort_order')->get();
        $years = Document::query()->published()->select('year')->distinct()->orderByDesc('year')->pluck('year');

        return view('public.transparency.documents.index', [
            'title' => 'Dokumen Publik',
            'metaTitle' => 'Dokumen Publik | Desa Pandanwangi',
            'metaDescription' => 'Peraturan desa, APBDes, laporan, dan dokumen publik lainnya.',
            'documents' => $query->orderByDesc('year')->orderByDesc('published_at')->paginate(12)->withQueryString(),
            'categories' => $categories,
            'years' => $years,
            'selectedCategory' => $category,
            'selectedYear' => $year ?: null,
            'query' => $term,
            'breadcrumbs' => [['label' => 'Transparansi', 'url' => route('transparency.index')], ['label' => 'Dokumen Publik']],
        ]);
    }

    public function documentFile(string $slug, bool $inline = false)
    {
        $document = Document::query()->published()->with('fileMedia')->where('slug', $slug)->firstOrFail();
        $media = $document->fileMedia;
        abort_unless($media, 404);
        $disk = Storage::disk($media->disk);
        abort_unless($disk->exists($media->path), 404);

        if (! $inline) {
            Document::query()->whereKey($document->id)->increment('download_count');
        }

        $inline = $inline && $media->mime_type === 'application/pdf';
        $disposition = $inline ? 'inline' : 'attachment';

        $filename = preg_replace('/["\r\n]/', '', basename((string) $media->original_name)) ?: 'dokumen.'.$media->extension;

        return $disk->response($media->path, $filename, [
            'Content-Type' => $media->mime_type,
            'Content-Disposition' => $disposition.'; filename="'.addslashes($filename).'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function documentDownload(string $slug)
    {
        return $this->documentFile($slug);
    }

    public function documentPreview(string $slug)
    {
        return $this->documentFile($slug, true);
    }

    public function documentShow(string $slug)
    {
        $document = Document::query()->published()->with(['category', 'fileMedia'])->where('slug', $slug)->firstOrFail();

        return view('public.transparency.documents.show', [
            'document' => $document,
            'title' => $document->title,
            'metaTitle' => $document->title.' | Dokumen Publik',
            'metaDescription' => Str::limit(strip_tags((string) $document->description), 160),
            'breadcrumbs' => [['label' => 'Transparansi', 'url' => route('transparency.index')], ['label' => 'Dokumen Publik', 'url' => route('documents.index')], ['label' => $document->title]],
        ]);
    }

    public function budgetCsv(int $year): StreamedResponse
    {
        $budgetYear = BudgetYear::query()->where('status', 'published')->where('year', $year)->firstOrFail();
        $items = BudgetItem::query()->where('budget_year_id', $budgetYear->id)->orderBy('type')->orderBy('sort_order')->get();

        return response()->streamDownload(static function () use ($items): void {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['Jenis', 'Kode', 'Uraian', 'Anggaran (Rp)', 'Realisasi (Rp)', 'Persentase']);
            foreach ($items as $item) {
                $budget = (float) $item->budget_amount;
                fputcsv($output, [
                    $item->type->value, $item->code, $item->name, $budget, (float) $item->realization_amount,
                    $budget > 0 ? round(((float) $item->realization_amount / $budget) * 100, 2).'%' : '0%',
                ]);
            }
            fclose($output);
        }, 'apbdes-'.$year.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function statistics(Request $request): View
    {
        $filters = $request->validate(['tahun' => ['nullable', 'integer', 'between:1900,2200']], [
            'tahun.integer' => 'Tahun harus berupa angka.',
        ]);
        $latestYear = StatisticItem::query()->max('year');
        $years = StatisticItem::query()->select('year')->distinct()->orderByDesc('year')->pluck('year');
        $requestedYear = (int) ($filters['tahun'] ?? 0);
        $year = $requestedYear && $years->contains($requestedYear) ? $requestedYear : $latestYear;
        $categories = StatisticCategory::query()->where('is_active', true)
            ->with(['items' => static fn ($items) => $items->orderBy('year')->orderBy('sort_order')])
            ->orderBy('sort_order')->get();

        return view('public.transparency.statistics.index', [
            'title' => 'Statistik Desa',
            'metaTitle' => 'Statistik Desa Pandanwangi',
            'metaDescription' => 'Data statistik agregat Desa Pandanwangi menurut tahun dan kategori.',
            'categories' => $categories,
            'years' => $years,
            'selectedYear' => $year,
            'updatedAt' => StatisticItem::query()->when($year, static fn ($items) => $items->where('year', $year))->max('updated_at'),
            'breadcrumbs' => [['label' => 'Statistik Desa']],
        ]);
    }

    public function statisticsCsv(Request $request): StreamedResponse
    {
        $filters = $request->validate(['tahun' => ['nullable', 'integer', 'between:1900,2200']], [
            'tahun.integer' => 'Tahun harus berupa angka.',
        ]);
        $year = (int) ($filters['tahun'] ?? 0);
        $query = StatisticItem::query()->with('category')->orderBy('year')->orderBy('statistic_category_id')->orderBy('sort_order');
        if ($year) {
            $query->where('year', $year);
        }
        $items = $query->get();

        return response()->streamDownload(static function () use ($items): void {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['Kategori', 'Tahun', 'Label', 'Nilai']);
            foreach ($items as $item) {
                fputcsv($output, [$item->category?->name, $item->year, $item->label, $item->value]);
            }
            fclose($output);
        }, 'statistik-desa'.($year ? '-'.$year : '').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function eventCalendar(string $slug)
    {
        $event = Event::query()->published()->where('slug', $slug)->firstOrFail();
        $start = $event->start_at->copy()->timezone('Asia/Jakarta');
        $end = ($event->end_at ?? $event->start_at->copy()->addHour())->copy()->timezone('Asia/Jakarta');
        $date = static fn (Carbon $value): string => $value->format('Ymd\THis');
        $escape = static fn (string $value): string => str_replace(['\\', ';', ',', "\n"], ['\\\\', '\\;', '\\,', '\\n'], $value);
        $lines = [
            'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Desa Pandanwangi//Agenda//ID', 'CALSCALE:GREGORIAN',
            'BEGIN:VEVENT', 'UID:event-'.$event->id.'@'.parse_url(config('app.url'), PHP_URL_HOST),
            'DTSTAMP:'.now('UTC')->format('Ymd\THis\Z'), 'DTSTART;TZID=Asia/Jakarta:'.$date($start),
            'DTEND;TZID=Asia/Jakarta:'.$date($end), 'SUMMARY:'.$escape($event->title),
            'DESCRIPTION:'.$escape(strip_tags($event->description)), 'LOCATION:'.$escape((string) $event->location_name),
            'URL:'.route('agenda.show', ['slug' => $event->slug]), 'END:VEVENT', 'END:VCALENDAR',
        ];

        return response(implode("\r\n", $lines)."\r\n", 200, [
            'Content-Type' => 'text/calendar; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="agenda-'.$event->slug.'.ics"',
        ]);
    }
}
