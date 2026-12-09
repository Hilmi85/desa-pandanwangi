<?php

namespace App\Http\Controllers;

use App\Models\Hamlet;
use App\Models\HighlightStat;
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

        $descriptions = [
            'overview' => 'Sekilas profil Desa Pandanwangi: sejarah, visi, kondisi wilayah, dan pemerintahan desa.',
            'sejarah' => 'Jejak awal dan perkembangan Desa Pandanwangi dari masa ke masa.',
            'visi-misi' => 'Arah dan langkah pembangunan desa untuk mewujudkan kesejahteraan warga.',
            'geografis' => 'Luas wilayah, ketinggian, iklim, serta batas administratif desa.',
            'demografi' => 'Gambaran data agregat penduduk Desa Pandanwangi.',
            'pemerintahan' => 'Susunan perangkat dan struktur organisasi Pemerintah Desa Pandanwangi.',
            'dusun' => 'Kenali dusun-dusun yang membentuk wilayah Desa Pandanwangi.',
        ];

        $views = [
            'overview' => 'public.profile.overview.index',
            'sejarah' => 'public.profile.history.index',
            'visi-misi' => 'public.profile.vision-mission.index',
            'geografis' => 'public.profile.geography.index',
            'demografi' => 'public.profile.demographics.index',
            'pemerintahan' => 'public.profile.government.index',
            'dusun' => 'public.profile.hamlets.index',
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
                'highlights' => HighlightStat::query()->where('is_active', true)->orderBy('sort_order')->get(),
            ];
        });
        $title = $sections[$section];

        return view($views[$section], [
            'section' => $section,
            'title' => $title,
            'subtitle' => $descriptions[$section],
            'metaTitle' => $title.' | '.(app(PublicSiteData::class)->layoutData()['settings']['village_name'] ?? 'Desa Pandanwangi'),
            'metaDescription' => $title.' Desa Pandanwangi.',
            'profile' => $profileData['profile'],
            'officials' => $profileData['officials'],
            'hamlets' => $profileData['hamlets'],
            'demography' => $profileData['demography'],
            'highlights' => $profileData['highlights'],
            'selectedYear' => $profileData['selectedYear'],
            'richText' => app(RichTextSanitizer::class),
            'breadcrumbs' => [['label' => 'Profil Desa', 'url' => route('profile.index')], ['label' => $title]],
        ]);
    }

    public function dusun(string $slug): View
    {
        $hamlet = Hamlet::query()->with(['coverMedia', 'galleryItems.media'])->where('slug', $slug)->firstOrFail();

        return view('public.profile.hamlets.show', [
            'hamlet' => $hamlet,
            'title' => $hamlet->name,
            'breadcrumbs' => [['label' => 'Profil Desa', 'url' => route('profile.index')], ['label' => 'Informasi Dusun', 'url' => route('profile.section', ['section' => 'dusun'])], ['label' => $hamlet->name]],
        ]);
    }
}
