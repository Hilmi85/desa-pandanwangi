<?php

namespace App\Http\Controllers;

use App\Models\BudgetYear;
use App\Models\Document;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\Hamlet;
use App\Models\Page;
use App\Models\Post;
use App\Models\Potential;
use App\Models\Service;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class SitemapController extends BasePublicController
{
    public function index(): View
    {
        return view('public.sitemap.index', [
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

    public function xml(): Response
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

        return response()->view('public.sitemap.xml', ['urls' => $urls->unique()->values()])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
