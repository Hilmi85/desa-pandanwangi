<?php

namespace App;

use App\Models\Document;
use App\Models\Event;
use App\Models\Post;
use App\Models\Potential;
use App\Models\Service;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Support\Facades\DB;

class PublicSearch
{
    public function results(string $term, ?string $kind = null)
    {
        $query = $this->query($term);
        if ($kind && in_array($kind, ['news', 'announcement', 'agenda', 'document', 'service', 'potential'], true)) {
            $query->where('kind', $kind);
        }

        return $query->paginate(12)->withQueryString();
    }

    /**
     * @return array<string, int>
     */
    public function counts(string $term): array
    {
        return $this->query($term)
            ->reorder()
            ->select('kind')
            ->selectRaw('count(*) as total')
            ->groupBy('kind')
            ->pluck('total', 'kind')
            ->map(static fn ($total): int => (int) $total)
            ->all();
    }

    public function suggestions(string $term)
    {
        return $this->query($term)->limit(5)->get()->map(static function (object $result): array {
            return [
                'title' => $result->title,
                'type' => self::typeLabel($result->kind),
                'url' => self::resultUrl($result->kind, $result->slug),
            ];
        });
    }

    public static function resultUrl(string $kind, string $slug): string
    {
        return match ($kind) {
            'news' => route('news.show', ['slug' => $slug]),
            'announcement' => route('announcements.show', ['slug' => $slug]),
            'agenda' => route('agenda.show', ['slug' => $slug]),
            'document' => route('documents.show', ['slug' => $slug]),
            'service' => route('services.show', ['slug' => $slug]),
            'potential' => route('potentials.show', ['slug' => $slug]),
            default => route('home'),
        };
    }

    public static function typeLabel(string $kind): string
    {
        return match ($kind) {
            'news' => 'Berita',
            'announcement' => 'Pengumuman',
            'agenda' => 'Agenda',
            'document' => 'Dokumen',
            'service' => 'Layanan',
            'potential' => 'Potensi',
            default => 'Informasi',
        };
    }

    private function query(string $term)
    {
        $posts = Post::query()->published()->whereIn('type', ['news', 'announcement']);
        $events = Event::query()->published();
        $documents = Document::query()->published();
        $services = Service::query()->published();
        $potentials = Potential::query()->published();

        $this->applySearch($posts, ['title', 'excerpt', 'content'], $term);
        $this->applySearch($events, ['title', 'description'], $term);
        $this->applySearch($documents, ['title', 'description'], $term);
        $this->applySearch($services, ['name', 'short_description', 'description'], $term);
        $this->applySearch($potentials, ['name', 'description'], $term);

        $queries = [
            $posts->selectRaw('type as kind, id, title, slug, excerpt as summary, published_at'),
            $events->selectRaw("'agenda' as kind, id, title, slug, description as summary, published_at"),
            $documents->selectRaw("'document' as kind, id, title, slug, description as summary, published_at"),
            $services->selectRaw("'service' as kind, id, name as title, slug, short_description as summary, published_at"),
            $potentials->selectRaw("'potential' as kind, id, name as title, slug, description as summary, published_at"),
        ];

        /** @var EloquentBuilder $union */
        $union = array_shift($queries);

        foreach ($queries as $query) {
            $union->unionAll($query);
        }

        return DB::query()
            ->fromSub($union->toBase(), 'public_search_results')
            ->select(['kind', 'id', 'title', 'slug', 'summary', 'published_at'])
            ->orderByDesc('published_at');
    }

    /** @param array<int, string> $columns */
    private function applySearch(EloquentBuilder $query, array $columns, string $term): void
    {
        $term = trim(preg_replace('/\s+/u', ' ', str_replace(
            ['+', '-', '>', '<', '(', ')', '~', '*', '"', '@', '%', '_', '\\'],
            ' ',
            $term,
        )) ?? '');

        if ($term === '') {
            $query->whereRaw('1 = 0');

            return;
        }

        if (DB::connection()->getDriverName() === 'sqlite') {
            $query->whereAny($columns, 'like', '%'.$term.'%');

            return;
        }

        $query->whereFullText($columns, $term);
    }
}
