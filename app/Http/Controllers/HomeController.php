<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\HighlightStat;
use App\Models\Post;
use App\Models\Potential;
use App\Models\Service;
use App\PublicPageCache;
use App\PublicSiteData;
use Illuminate\View\View;

class HomeController extends BasePublicController
{
    public function index(): View
    {
        $data = PublicPageCache::remember('home', 300, static function (): array {
            $newsQuery = Post::query()->published()->where('type', 'news')
                ->with(['category', 'thumbnail', 'author']);
            $featuredNews = (clone $newsQuery)->where('is_featured', true)->orderByDesc('published_at')->first()
                ?? (clone $newsQuery)->orderByDesc('published_at')->first();

            $otherNews = (clone $newsQuery)
                ->when($featuredNews, static fn ($query) => $query->whereKeyNot($featuredNews->getKey()))
                ->orderByDesc('published_at')
                ->limit(2)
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
                'homeServices' => Service::query()->published()->orderBy('sort_order')->limit(3)->get(),
                'featuredPotentials' => Potential::query()->published()->where('is_featured', true)
                    ->with(['category', 'coverMedia'])->orderByDesc('updated_at')->limit(3)->get(),
                'latestGalleries' => Gallery::query()->published()->with('coverMedia')->withCount('items')
                    ->orderByDesc('event_date')->orderByDesc('published_at')->limit(3)->get(),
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

        return view('public.beranda.index', $data + [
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
}
