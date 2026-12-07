<?php

namespace App\Http\Controllers;

use App\Models\Hamlet;
use App\Models\StatisticCategory;
use App\Models\StatisticItem;
use App\Models\VillageProfile;
use App\PublicPageCache;
use App\PublicSiteData;
use App\RichTextSanitizer;
use Illuminate\View\View;

class ProfileController extends BasePublicController
{
    public function index(string $section = 'overview'): View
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
        $navigation = collect($sections)->map(static fn (string $label, string $key): array => [
            'title' => $label,
            'url' => $key === 'overview' ? route('profile.index') : route('profile.section', ['section' => $key]),
            'active' => $key === $section,
        ])->values();
        $title = $sections[$section];

        return view('public.profil.index', [
            'section' => $section,
            'title' => $title,
            'metaTitle' => $title.' | '.(app(PublicSiteData::class)->layoutData()['settings']['village_name'] ?? 'Desa Pandanwangi'),
            'metaDescription' => $title.' Desa Pandanwangi.',
            'profile' => $profileData['profile'],
            'navigation' => $navigation,
            'officials' => $profileData['officials'],
            'hamlets' => $profileData['hamlets'],
            'demography' => $profileData['demography'],
            'selectedYear' => $profileData['selectedYear'],
            'richText' => app(RichTextSanitizer::class),
            'breadcrumbs' => [['label' => 'Profil Desa', 'url' => route('profile.index')], ['label' => $title]],
        ]);
    }

    public function dusun(string $slug): View
    {
        $hamlet = Hamlet::query()->with(['coverMedia', 'galleryItems.media'])->where('slug', $slug)->firstOrFail();

        return view('public.profil.dusun', [
            'hamlet' => $hamlet,
            'title' => $hamlet->name,
            'breadcrumbs' => [['label' => 'Profil Desa', 'url' => route('profile.index')], ['label' => 'Informasi Dusun', 'url' => route('profile.section', ['section' => 'dusun'])], ['label' => $hamlet->name]],
        ]);
    }
}
