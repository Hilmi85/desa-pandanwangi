<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\BudgetYear;
use App\Models\ContactMessage;
use App\Models\Document;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\Hamlet;
use App\Models\HighlightStat;
use App\Models\Page;
use App\Models\Post;
use App\Models\Potential;
use App\Models\Service;
use App\Models\StatisticCategory;
use App\Models\StatisticItem;
use App\Models\VillageOfficial;
use App\Models\VillageProfile;
use App\PublicPageCache;
use App\PublicSearch;
use App\PublicSiteData;
use App\RichTextSanitizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class PublicSiteController extends Controller
{
    public function home(): View
    {
        $data = PublicPageCache::remember('home', 300, static function (): array {
            $newsQuery = Post::query()->published()->where('type', 'news')
                ->with(['category', 'thumbnail', 'author']);
            $featuredNews = (clone $newsQuery)->where('is_featured', true)->orderByDesc('published_at')->first()
                ?? (clone $newsQuery)->orderByDesc('published_at')->first();

            $otherNews = (clone $newsQuery)
                ->when($featuredNews, static fn ($query) => $query->whereKeyNot($featuredNews->getKey()))
                ->orderByDesc('published_at')
                ->limit(3)
                ->get();

            return [
                'banners' => Banner::query()->where('is_active', true)
                    ->where(static fn ($query) => $query->whereNull('start_at')->orWhere('start_at', '<=', now()))
                    ->where(static fn ($query) => $query->whereNull('end_at')->orWhere('end_at', '>=', now()))
                    ->with('media')->orderBy('sort_order')->limit(5)->get(),
                'pinnedAnnouncements' => Post::query()->published()->where('type', 'announcement')
                    ->where('is_pinned', true)->where(static fn ($query) => $query->whereNull('expired_at')->orWhere('expired_at', '>=', now()))
                    ->orderByDesc('published_at')->limit(5)->get(),
                'highlights' => HighlightStat::query()->where('is_active', true)->orderBy('sort_order')->get(),
                'featuredNews' => $featuredNews,
                'otherNews' => $otherNews,
                'upcomingEvents' => Event::query()->published()
                    ->where(static fn ($query) => $query->where('start_at', '>=', now())->orWhere(static fn ($ongoing) => $ongoing->where('start_at', '<=', now())->where(static fn ($end) => $end->where('end_at', '>=', now())->orWhere(static fn ($singleTime) => $singleTime->whereNull('end_at')->whereDate('start_at', now()->toDateString())))))
                    ->with('thumbnail')->orderBy('start_at')->limit(3)->get(),
                'homeServices' => Service::query()->published()->orderBy('sort_order')->limit(6)->get(),
                'featuredPotentials' => Potential::query()->published()->where('is_featured', true)
                    ->with(['category', 'coverMedia'])->orderByDesc('updated_at')->limit(6)->get(),
                'latestGalleries' => Gallery::query()->published()->with('coverMedia')->withCount('items')
                    ->orderByDesc('event_date')->orderByDesc('published_at')->limit(6)->get(),
            ];
        });

        $layoutData = app(PublicSiteData::class)->layoutData();
        $site = $layoutData['settings'];
        $mapEmbedUrl = $this->safeEmbedUrl($site['map_embed_url'] ?? null);
        $organization = [
            '@context' => 'https://schema.org',
            '@type' => 'GovernmentOrganization',
            'name' => $site['village_name'] ?? 'Desa Pandanwangi',
            'description' => $site['seo_description'] ?? '',
            'url' => route('home'),
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => $site['address'] ?? '',
                'addressCountry' => 'ID',
            ],
            'telephone' => $site['phone'] ?? '',
        ];

        return view('public.home', $data + [
            'headName' => $site['head_name'] ?? '',
            'headPhoto' => $layoutData['media'][(int) ($site['head_photo_media_id'] ?? 0)] ?? null,
            'mapEmbedUrl' => $mapEmbedUrl,
            'welcomeTitle' => $site['welcome_title'] ?? ($site['village_name'] ?? 'Desa Pandanwangi'),
            'welcomeText' => $site['welcome_text'] ?? '',
            'title' => 'Beranda',
            'metaTitle' => $site['seo_title'] ?? ($site['village_name'] ?? 'Desa Pandanwangi'),
            'metaDescription' => $site['seo_description'] ?? '',
            'canonical' => route('home'),
            'breadcrumbs' => [],
            'jsonLd' => [$organization],
        ]);
    }

    public function profile(string $section = 'overview'): View
    {
        $sections = [
            'overview' => 'Profil Desa',
            'sejarah' => 'Sejarah Desa',
            'visi-misi' => 'Visi dan Misi',
            'geografis' => 'Kondisi Geografis',
            'demografi' => 'Demografi',
            'pemerintahan' => 'Pemerintahan Desa',
            'dusun' => 'Informasi Dusun',
        ];

        abort_unless(array_key_exists($section, $sections), 404);

        $profileData = PublicPageCache::remember('profile:'.$section, 600, function () use ($section): array {
            $profile = VillageProfile::query()->where('singleton_key', 'main')->with('boundaryMapMedia')->first();
            $maxYear = StatisticItem::query()->max('year');
            $demography = StatisticCategory::query()->where('is_active', true)->with(['items' => static fn ($query) => $query->when($maxYear, static fn ($items) => $items->where('year', $maxYear))->orderBy('sort_order')])->orderBy('sort_order')->get();

            return [
                'profile' => $profile,
                'selectedYear' => $maxYear,
                'demography' => $demography,
                'officials' => $section === 'pemerintahan' ? $this->officialTree() : collect(),
                'hamlets' => $section === 'dusun' ? Hamlet::query()->with('coverMedia')->orderBy('name')->get() : collect(),
            ];
        });
        $profile = $profileData['profile'];
        $maxYear = $profileData['selectedYear'];
        $demography = $profileData['demography'];
        $officials = $profileData['officials'];
        $hamlets = $profileData['hamlets'];
        $navigation = collect($sections)->map(static fn (string $label, string $key): array => [
            'title' => $label,
            'url' => $key === 'overview' ? route('profile.index') : route('profile.section', ['section' => $key]),
            'active' => $key === $section,
        ])->values();
        $title = $sections[$section];
        $richText = app(RichTextSanitizer::class);

        return view('public.profile', [
            'section' => $section,
            'title' => $title,
            'metaTitle' => $title.' | '.(app(PublicSiteData::class)->layoutData()['settings']['village_name'] ?? 'Desa Pandanwangi'),
            'metaDescription' => $title.' Desa Pandanwangi.',
            'profile' => $profile,
            'navigation' => $navigation,
            'officials' => $officials,
            'hamlets' => $hamlets,
            'demography' => $demography,
            'selectedYear' => $maxYear,
            'richText' => $richText,
            'breadcrumbs' => [['label' => 'Profil Desa', 'url' => route('profile.index')], ['label' => $title]],
        ]);
    }

    public function listing(Request $request, string $module): View
    {
        return app(PublicContentController::class)->listing($request, $module);
    }

    public function detail(Request $request): View
    {
        return app(PublicContentController::class)->detail(
            (string) $request->route('module'),
            (string) $request->route('slug'),
        );
    }

    public function gallery(): View
    {
        return app(PublicContentController::class)->gallery(request());
    }

    public function transparency(): View
    {
        return app(PublicContentController::class)->transparency();
    }

    public function statistics(): View
    {
        return app(PublicContentController::class)->statistics(request());
    }

    public function contact(): View
    {
        $settings = app(PublicSiteData::class)->layoutData()['settings'];
        $hours = is_array($settings['service_hours'] ?? null) ? $settings['service_hours'] : [];
        $todayHours = $this->todayHours($hours);
        $embedUrl = $this->safeEmbedUrl($settings['map_embed_url'] ?? null);

        return view('public.contact', [
            'title' => 'Kontak dan Lokasi',
            'metaTitle' => 'Kontak dan Lokasi | '.($settings['village_name'] ?? 'Desa Pandanwangi'),
            'metaDescription' => 'Alamat, kanal kontak, jam pelayanan, dan lokasi kantor desa.',
            'settings' => $settings,
            'hours' => $hours,
            'todayHours' => $todayHours,
            'isOfficeOpen' => $this->isOfficeOpen($todayHours),
            'mapEmbedUrl' => $embedUrl,
            'breadcrumbs' => [['label' => 'Kontak dan Lokasi']],
        ]);
    }

    public function submitContact(Request $request): RedirectResponse
    {
        if (filled($request->input('website_url'))) {
            return back()->with('contact_status', 'Terima kasih. Pesan Anda sudah kami terima dan akan ditindaklanjuti petugas desa.');
        }

        $request->merge([
            'name' => trim((string) $request->input('name')),
            'contact' => trim((string) $request->input('contact')),
            'message' => trim((string) $request->input('message')),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'contact' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
            'privacy' => ['accepted'],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'name.max' => 'Nama maksimal 100 karakter.',
            'contact.required' => 'Email atau nomor telepon wajib diisi.',
            'contact.max' => 'Email atau nomor telepon maksimal 150 karakter.',
            'message.required' => 'Pesan wajib diisi.',
            'message.min' => 'Pesan minimal 10 karakter.',
            'message.max' => 'Pesan maksimal 2000 karakter.',
            'privacy.accepted' => 'Anda perlu menyetujui kebijakan privasi.',
        ], [
            'name' => 'Nama',
            'contact' => 'Email atau nomor telepon',
            'message' => 'Pesan',
            'privacy' => 'Persetujuan kebijakan privasi',
        ]);

        ContactMessage::query()->create([
            'name' => $validated['name'],
            'contact' => $validated['contact'],
            'message' => $validated['message'],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('contact_status', 'Terima kasih. Pesan Anda sudah kami terima dan akan ditindaklanjuti petugas desa.');
    }

    public function search(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'tipe' => ['nullable', 'string', Rule::in(['news', 'announcement', 'agenda', 'document', 'service', 'potential'])],
        ], [
            'q.string' => 'Kata pencarian harus berupa teks.',
            'q.max' => 'Kata pencarian maksimal 120 karakter.',
            'tipe.in' => 'Jenis informasi yang dipilih tidak tersedia.',
        ], ['q' => 'Kata pencarian', 'tipe' => 'Jenis informasi']);
        $query = trim((string) ($filters['q'] ?? ''));
        $kind = $filters['tipe'] ?? null;
        $search = app(PublicSearch::class);
        $results = mb_strlen($query) >= 3 ? $search->results($query, $kind) : null;

        return view('public.search', [
            'title' => 'Pencarian',
            'metaTitle' => 'Pencarian Informasi Desa',
            'metaDescription' => 'Cari berita, agenda, dokumen, layanan, dan potensi Desa Pandanwangi.',
            'query' => $query,
            'selectedType' => $kind,
            'counts' => mb_strlen($query) >= 3 ? $search->counts($query) : [],
            'results' => $results,
            'breadcrumbs' => [['label' => 'Pencarian']],
        ]);
    }

    public function searchSuggestions(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
        ], [
            'q.string' => 'Kata pencarian harus berupa teks.',
            'q.max' => 'Kata pencarian maksimal 120 karakter.',
        ], ['q' => 'Kata pencarian']);
        $query = trim((string) ($filters['q'] ?? ''));

        if (mb_strlen($query) < 3) {
            return response()->json([]);
        }

        return response()->json(app(PublicSearch::class)->suggestions($query));
    }

    public function hamlet(string $slug): View
    {
        $hamlet = Hamlet::query()->with('coverMedia')->where('slug', $slug)->firstOrFail();

        return view('public.hamlet', [
            'hamlet' => $hamlet,
            'title' => $hamlet->name,
            'metaTitle' => $hamlet->name.' | Informasi Dusun',
            'metaDescription' => Str::limit(strip_tags((string) $hamlet->description), 160),
            'breadcrumbs' => [
                ['label' => 'Profil Desa', 'url' => route('profile.index')],
                ['label' => 'Dusun', 'url' => route('profile.section', ['section' => 'dusun'])],
                ['label' => $hamlet->name],
            ],
        ]);
    }

    public function privacy(): View
    {
        return $this->page('kebijakan-privasi');
    }

    public function page(string $slug): View
    {
        $page = Page::query()->published()->where('slug', $slug)->firstOrFail();

        return view('public.page', [
            'page' => $page,
            'title' => $page->title,
            'metaTitle' => $page->meta_title ?: $page->title,
            'metaDescription' => $page->meta_description ?: Str::limit(strip_tags($page->content), 160),
            'richText' => app(RichTextSanitizer::class),
            'breadcrumbs' => [['label' => $page->title]],
        ]);
    }

    public function sitemap(): View
    {
        return view('public.sitemap', [
            'title' => 'Peta Situs',
            'metaTitle' => 'Peta Situs Desa Pandanwangi',
            'metaDescription' => 'Daftar halaman dan informasi publik Desa Pandanwangi.',
            'pages' => Page::query()->published()->orderBy('title')->get(),
            'news' => Post::query()->published()->where('type', 'news')->orderByDesc('published_at')->limit(100)->get(),
            'announcements' => Post::query()->published()->where('type', 'announcement')->orderByDesc('published_at')->limit(100)->get(),
            'events' => Event::query()->published()->orderByDesc('published_at')->limit(100)->get(),
            'galleries' => Gallery::query()->published()->orderByDesc('published_at')->limit(100)->get(),
            'services' => Service::query()->published()->orderBy('sort_order')->get(),
            'potentials' => Potential::query()->published()->orderBy('name')->get(),
            'documents' => Document::query()->published()->orderByDesc('year')->orderBy('title')->get(),
            'breadcrumbs' => [['label' => 'Peta Situs']],
        ]);
    }

    public function sitemapXml(): Response
    {
        $urls = collect([
            route('home'), route('profile.index'), route('news.index'), route('announcements.index'),
            route('profile.section', ['section' => 'sejarah']), route('profile.section', ['section' => 'visi-misi']),
            route('profile.section', ['section' => 'geografis']), route('profile.section', ['section' => 'demografi']),
            route('profile.section', ['section' => 'pemerintahan']), route('agenda.index'), route('gallery.index'),
            route('transparency.index'), route('budget.index'), route('documents.index'), route('services.index'),
            route('potentials.index'), route('statistics'), route('contact'), route('privacy'),
        ]);

        $append = static function (string $routeName, $records) use ($urls): void {
            foreach ($records as $record) {
                $urls->push(route($routeName, ['slug' => $record->slug]));
            }
        };

        $append('news.show', Post::query()->published()->where('type', 'news')->get(['slug']));
        $append('announcements.show', Post::query()->published()->where('type', 'announcement')->get(['slug']));
        $append('agenda.show', Event::query()->published()->get(['slug']));
        $append('gallery.show', Gallery::query()->published()->get(['slug']));
        $append('documents.show', Document::query()->published()->get(['slug']));
        $append('services.show', Service::query()->published()->get(['slug']));
        $append('potentials.show', Potential::query()->published()->get(['slug']));

        foreach (BudgetYear::query()->where('status', 'published')->get(['year']) as $budgetYear) {
            $urls->push(route('budget.year', ['year' => $budgetYear->year]));
        }

        foreach (Hamlet::query()->get(['slug']) as $hamlet) {
            $urls->push(route('profile.hamlet.show', ['slug' => $hamlet->slug]));
        }

        foreach (Page::query()->published()->where('slug', '!=', 'kebijakan-privasi')->get(['slug']) as $page) {
            $urls->push(route('pages.show', ['slug' => $page->slug]));
        }

        return response()->view('public.sitemap-xml', ['urls' => $urls->unique()->values()])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    private function officialTree(): Collection
    {
        $groups = VillageOfficial::query()->where('is_active', true)->with('photoMedia')->get()
            ->sortBy(fn (VillageOfficial $official): array => [
                $this->officialPositionRank($official->position),
                $official->sort_order,
                mb_strtolower($official->name),
            ])->values()->groupBy('parent_id');

        $build = function ($parentId) use (&$build, $groups): Collection {
            return ($groups->get($parentId) ?? collect())->map(function (VillageOfficial $official) use (&$build) {
                return [
                    'official' => $official,
                    'children' => $build($official->id),
                ];
            })->values();
        };

        return $build(null);
    }

    private function officialPositionRank(string $position): int
    {
        $position = mb_strtolower($position);

        return match (true) {
            str_contains($position, 'kepala desa') => 0,
            str_contains($position, 'sekdes'), str_contains($position, 'sekretaris desa') => 1,
            str_contains($position, 'kaur') => 2,
            str_contains($position, 'kasi') => 3,
            str_contains($position, 'kepala dusun') => 4,
            default => 5,
        };
    }

    private function todayHours(array $hours): array
    {
        $day = strtolower(now()->locale('id')->translatedFormat('l'));
        $mapping = [
            'senin' => ['monday', 'senin'], 'selasa' => ['tuesday', 'selasa'],
            'rabu' => ['wednesday', 'rabu'], 'kamis' => ['thursday', 'kamis'],
            'jumat' => ['friday', 'jumat'], 'sabtu' => ['saturday', 'sabtu'],
            'minggu' => ['sunday', 'minggu'],
        ];
        $keys = $mapping[$day] ?? ['monday', 'senin'];

        foreach ($keys as $key) {
            if (isset($hours[$key]) && is_array($hours[$key])) {
                return $hours[$key];
            }
        }

        return [];
    }

    private function isOfficeOpen(array $hours): bool
    {
        $open = $hours['open'] ?? $hours['start'] ?? null;
        $close = $hours['close'] ?? $hours['end'] ?? null;

        if (($hours['closed'] ?? false) || ! is_string($open) || ! is_string($close)) {
            return false;
        }

        $now = now()->format('H:i');

        return $now >= $open && $now <= $close;
    }

    private function safeEmbedUrl(mixed $url): ?string
    {
        if (! is_string($url) || ! str_starts_with($url, 'https://')) {
            return null;
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        return in_array($host, ['www.google.com', 'maps.google.com', 'maps.app.goo.gl'], true) ? $url : null;
    }
}
