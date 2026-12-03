<?php

namespace App\Http\Controllers\Admin;

use App\Admin\AdminModuleRegistry;
use App\Admin\AuditTrail;
use App\ContentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveModuleRequest;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Media;
use App\Models\Post;
use App\Models\Service;
use App\Models\Tag;
use App\Models\VillageOfficial;
use App\RichTextSanitizer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminModuleController extends Controller
{
    public function __construct(private readonly AdminModuleRegistry $registry) {}

    public function index(Request $request, string $module): View
    {
        $definition = $this->registry->get($module);
        $model = $definition['model'];
        $sortable = array_filter(array_keys($definition['columns'] ?? []), fn (string $column): bool => ! str_contains($column, '.'));
        $sortable = array_merge($sortable, ['created_at', 'updated_at']);
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', 'max:30'],
            'category_id' => ['nullable', 'integer', 'min:1'],
            'year' => ['nullable', 'integer', 'between:1900,2100'],
            'type' => ['nullable', 'string', 'max:30'],
            'sort' => ['nullable', 'string', Rule::in($sortable)],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'per_page' => ['nullable', 'integer', Rule::in([10, 25, 50])],
        ], [
            'q.string' => 'Pencarian harus berupa teks.',
            'q.max' => 'Pencarian maksimal 100 karakter.',
            'category_id.integer' => 'Kategori yang dipilih tidak valid.',
            'year.integer' => 'Tahun harus berupa angka.',
            'sort.in' => 'Kolom pengurutan tidak tersedia.',
            'direction.in' => 'Urutan kolom tidak valid.',
            'per_page.in' => 'Jumlah baris per halaman harus 10, 25, atau 50.',
        ], [
            'category_id' => 'Kategori',
            'year' => 'Tahun',
            'sort' => 'Kolom pengurutan',
            'direction' => 'Urutan',
            'per_page' => 'Jumlah baris per halaman',
        ]);
        $query = $model::query();
        $trash = $request->routeIs('admin.modules.trash') || $request->boolean('trash');

        if ($trash) {
            abort_unless(($definition['trash'] ?? false) && $this->usesSoftDeletes($model), 404);
            $query->onlyTrashed();
        }

        foreach ($definition['scope'] ?? [] as $column => $value) {
            $query->where($column, $value);
        }

        $statusValues = array_keys($definition['status_values'] ?? [
            'draft' => 'Draf',
            'published' => 'Terbit',
            'scheduled' => 'Terjadwal',
            'archived' => 'Diarsipkan',
        ]);
        if (! $trash && isset($definition['status'])) {
            $status = $filters['status'] ?? null;
            if (in_array($status, $statusValues, true)) {
                $query->where('status', $status);
            }
        }

        if ($search = trim((string) ($filters['q'] ?? ''))) {
            $query->where(function ($subquery) use ($definition, $search): void {
                foreach ($definition['search'] ?? [] as $column) {
                    $subquery->orWhere($column, 'like', '%'.$search.'%');
                }
            });
        }

        foreach (['category_id' => 'category_id', 'year' => 'year', 'type' => 'type'] as $filter => $column) {
            if (isset($filters[$filter]) && in_array($column, $this->tableColumns($model), true)) {
                $query->where($column, $filters[$filter]);
            }
        }

        $sort = $filters['sort'] ?? 'created_at';
        $direction = $filters['direction'] ?? 'desc';
        $perPage = (int) ($filters['per_page'] ?? 10);
        $items = $query->with($this->eagerLoads($definition))
            ->orderBy($sort, $direction)->paginate($perPage)->withQueryString();

        $counts = [];
        if (isset($definition['status'])) {
            foreach (['all' => null] + array_combine($statusValues, $statusValues) as $key => $status) {
                $countQuery = $model::query();
                foreach ($definition['scope'] ?? [] as $column => $value) {
                    $countQuery->where($column, $value);
                }
                $counts[$key] = $status ? (clone $countQuery)->where('status', $status)->count() : $countQuery->count();
            }
            if ($this->usesSoftDeletes($model)) {
                $counts['trash'] = $model::onlyTrashed()->when($definition['scope'] ?? [], function ($q) use ($definition): void {
                    foreach ($definition['scope'] as $column => $value) {
                        $q->where($column, $value);
                    }
                })->count();
            }
        }

        return view('admin.module', [
            'definition' => $definition,
            'items' => $items,
            'counts' => $counts,
            'isTrash' => $trash,
            'categories' => isset($definition['category_type'])
                ? Category::query()->where('type', $definition['category_type'])->orderBy('name')->pluck('name', 'id')
                : collect(),
        ]);
    }

    public function create(string $module): View
    {
        return $this->form($module, null);
    }

    public function edit(string $module, int $item): View
    {
        $definition = $this->registry->get($module);
        $record = $this->moduleQuery($definition)->findOrFail($item);

        return $this->form($module, $record);
    }

    public function store(SaveModuleRequest $request, string $module): RedirectResponse
    {
        $definition = $this->registry->get($module);
        $data = $request->validated();
        $tagIds = $data['tag_ids'] ?? [];
        $serviceRequirements = $data['requirements'] ?? [];
        $serviceSteps = $data['steps'] ?? [];
        unset($data['tag_ids']);
        unset($data['requirements'], $data['steps']);
        $intent = $request->input('intent', 'draft');
        $record = new ($definition['model']);
        $this->validateRelationships($data, $record);
        $this->applyPublication($request, $definition, $data, $intent);
        $this->validateModuleConstraints($data, $definition, $record);
        $this->prepareData($data, $definition, $record);
        $record->fill($definition['scope'] ?? []);
        $record->fill($data);

        if (in_array('author_id', $record->getFillable(), true)) {
            $record->author_id = $request->user()->id;
        }

        $record->save();
        if ($record instanceof Post) {
            $record->tags()->sync($tagIds);
        }
        if ($record instanceof Service) {
            $this->syncServiceDetails($record, $serviceRequirements, $serviceSteps);
        }
        $newValues = $record->getAttributes();
        if ($record instanceof Service) {
            $newValues['requirements'] = $record->requirements()->get(['requirement', 'is_required', 'sort_order'])->toArray();
            $newValues['steps'] = $record->steps()->get(['step_number', 'title', 'description'])->toArray();
        }
        app(AuditTrail::class)->record('create', $record, 'Membuat '.$definition['singular'].': '.$this->recordTitle($record, $definition), null, $newValues);

        $redirect = $module === 'apbdes'
            ? redirect()->route('admin.budget.show', $record->year)
            : redirect()->route('admin.modules.edit', [$module, $record->getKey()]);

        return $redirect
            ->with('status', 'Data berhasil disimpan.')
            ->with('clear_draft', 'admin-draft-'.$module.'-new');
    }

    public function update(SaveModuleRequest $request, string $module, int $item): RedirectResponse
    {
        $definition = $this->registry->get($module);
        $record = $this->moduleQuery($definition)->findOrFail($item);
        $old = $record->getAttributes();
        if ($record instanceof Post) {
            $old['tag_ids'] = $record->tags()->pluck('tags.id')->all();
        }
        if ($record instanceof Service) {
            $old['requirements'] = $record->requirements()->get(['requirement', 'is_required', 'sort_order'])->toArray();
            $old['steps'] = $record->steps()->get(['step_number', 'title', 'description'])->toArray();
        }
        $data = $request->validated();
        $tagIds = $data['tag_ids'] ?? [];
        $serviceRequirements = $data['requirements'] ?? [];
        $serviceSteps = $data['steps'] ?? [];
        unset($data['tag_ids']);
        unset($data['requirements'], $data['steps']);
        $intent = $request->input('intent', 'draft');
        $this->validateRelationships($data, $record);
        $this->applyPublication($request, $definition, $data, $intent);
        $this->validateModuleConstraints($data, $definition, $record);
        $this->prepareData($data, $definition, $record);
        $record->fill($data)->save();
        if ($record instanceof Post) {
            $record->tags()->sync($tagIds);
        }
        if ($record instanceof Service) {
            $this->syncServiceDetails($record, $serviceRequirements, $serviceSteps);
        }

        $newValues = $record->getAttributes();
        if ($record instanceof Post) {
            $newValues['tag_ids'] = $tagIds;
        }
        if ($record instanceof Service) {
            $newValues['requirements'] = $record->requirements()->get(['requirement', 'is_required', 'sort_order'])->toArray();
            $newValues['steps'] = $record->steps()->get(['step_number', 'title', 'description'])->toArray();
        }
        app(AuditTrail::class)->record('update', $record, 'Mengubah '.$definition['singular'].': '.$this->recordTitle($record, $definition), $old, $newValues);

        $redirect = $module === 'apbdes'
            ? redirect()->route('admin.budget.show', $record->year)
            : redirect()->route('admin.modules.edit', [$module, $record->getKey()]);

        return $redirect
            ->with('status', 'Perubahan berhasil disimpan.')
            ->with('clear_draft', 'admin-draft-'.$module.'-'.$record->getKey());
    }

    public function destroy(string $module, int $item): RedirectResponse
    {
        $definition = $this->registry->get($module);
        $record = $this->moduleQuery($definition)->findOrFail($item);
        if ($record instanceof Category) {
            abort_if($record->isInUse(), 422, 'Kategori masih digunakan. Pindahkan konten yang memakainya sebelum menghapus kategori ini.');
        }
        if ($record instanceof Tag) {
            abort_if($record->posts()->exists(), 422, 'Tag masih digunakan. Hapus tag dari berita atau pengumuman terlebih dahulu.');
        }
        $title = $this->recordTitle($record, $definition);
        $record->delete();
        app(AuditTrail::class)->record('delete', $record, 'Memindahkan '.$definition['singular'].' ke sampah: '.$title);

        $message = $this->usesSoftDeletes($definition['model'])
            ? 'Data dipindahkan ke Sampah.'
            : 'Data dihapus.';

        return redirect()->route('admin.modules.index', $module)
            ->with('status', $message)
            ->with('undo_url', $this->usesSoftDeletes($definition['model']) ? route('admin.modules.restore', [$module, $item]) : null);
    }

    public function restore(string $module, int $item): RedirectResponse
    {
        $definition = $this->registry->get($module);
        abort_unless($this->usesSoftDeletes($definition['model']), 404);
        $record = $this->moduleQuery($definition, true)->findOrFail($item);
        $record->restore();
        app(AuditTrail::class)->record('restore', $record, 'Memulihkan '.$definition['singular'].': '.$this->recordTitle($record, $definition));

        return redirect()->route('admin.modules.index', [$module, 'trash' => 1])->with('status', 'Data berhasil dipulihkan.');
    }

    public function forceDestroy(string $module, int $item): RedirectResponse
    {
        $definition = $this->registry->get($module);
        abort_unless($this->usesSoftDeletes($definition['model']), 404);
        $record = $this->moduleQuery($definition, true)->findOrFail($item);
        $title = $this->recordTitle($record, $definition);
        $record->forceDelete();
        app(AuditTrail::class)->record('force_delete', $definition['model'], 'Menghapus permanen '.$definition['singular'].': '.$title, null, ['id' => $item]);

        return redirect()->route('admin.modules.index', [$module, 'trash' => 1])->with('status', 'Data dihapus permanen.');
    }

    private function form(string $module, ?Model $record): View
    {
        $definition = $this->registry->get($module);
        $choices = [];
        foreach ($definition['fields'] ?? [] as $field) {
            if (($field['type'] ?? '') === 'category') {
                $field['category_type'] ??= $definition['category_type'] ?? 'post';
            }
            $choices[$field['name']] = $this->registry->choices($field);
        }

        $editorMedia = Media::query()->where('mime_type', 'like', 'image/%')->latest()->limit(100)->get();

        $serviceRequirements = $record instanceof Service
            ? $record->requirements()->get(['requirement', 'is_required', 'sort_order'])->toArray()
            : [];
        $serviceSteps = $record instanceof Service
            ? $record->steps()->get(['step_number', 'title', 'description'])->toArray()
            : [];

        return view('admin.form', [
            'definition' => $definition,
            'item' => $record,
            'choices' => $choices,
            'editorMedia' => $editorMedia,
            'serviceRequirements' => $serviceRequirements !== [] ? $serviceRequirements : [['requirement' => '', 'is_required' => false]],
            'serviceSteps' => $serviceSteps !== [] ? $serviceSteps : [['title' => '', 'description' => '']],
        ]);
    }

    /** @param array<int, array<string, mixed>> $requirements
     * @param  array<int, array<string, mixed>>  $steps
     */
    private function syncServiceDetails(Service $service, array $requirements, array $steps): void
    {
        $service->requirements()->delete();
        $service->steps()->delete();

        $sortOrder = 0;
        foreach ($requirements as $requirement) {
            $text = trim((string) ($requirement['requirement'] ?? ''));
            if ($text === '') {
                continue;
            }

            $service->requirements()->create([
                'requirement' => $text,
                'is_required' => (bool) ($requirement['is_required'] ?? false),
                'sort_order' => ++$sortOrder,
            ]);
        }

        $stepNumber = 0;
        foreach ($steps as $step) {
            $title = trim((string) ($step['title'] ?? ''));
            if ($title === '') {
                continue;
            }

            $service->steps()->create([
                'step_number' => ++$stepNumber,
                'title' => $title,
                'description' => filled($step['description'] ?? null) ? trim((string) $step['description']) : null,
            ]);
        }
    }

    /** @param array<string, mixed> $definition */
    private function moduleQuery(array $definition, bool $onlyTrashed = false): Builder
    {
        $model = $definition['model'];
        $query = $onlyTrashed ? $model::onlyTrashed() : $model::query();

        foreach ($definition['scope'] ?? [] as $column => $value) {
            $query->where($column, $value);
        }

        return $query;
    }

    /** @param array<string, mixed> $data */
    private function validateRelationships(array $data, Model $record): void
    {
        if (! $record instanceof VillageOfficial || ! isset($data['parent_id'])) {
            return;
        }

        $parentId = (int) $data['parent_id'];
        if ($record->exists && $parentId === $record->id) {
            throw ValidationException::withMessages([
                'parent_id' => 'Perangkat desa tidak dapat menjadi atasannya sendiri.',
            ]);
        }

        $visited = [];
        $currentId = $parentId;
        while ($currentId !== 0) {
            if (isset($visited[$currentId])) {
                throw ValidationException::withMessages([
                    'parent_id' => 'Susunan atasan mengandung hubungan yang berulang.',
                ]);
            }
            $visited[$currentId] = true;
            if ($record->exists && $currentId === $record->id) {
                throw ValidationException::withMessages([
                    'parent_id' => 'Perangkat desa tidak dapat dipindahkan ke bawah bawahannya sendiri.',
                ]);
            }

            $parent = VillageOfficial::query()->find($currentId);
            $currentId = (int) ($parent?->parent_id ?? 0);
        }
    }

    /** @param array<string, mixed> $data
     * @param  array<string, mixed>  $definition
     */
    private function validateModuleConstraints(array $data, array $definition, Model $record): void
    {
        if ($definition['key'] === 'berita' && ($data['status'] ?? null) === ContentStatus::Published->value && ($data['is_featured'] ?? false)) {
            $featuredCount = Post::query()
                ->where('type', 'news')
                ->where('status', ContentStatus::Published->value)
                ->where('is_featured', true)
                ->when($record->exists, fn ($query) => $query->where('id', '<>', $record->getKey()))
                ->count();
            abort_if($featuredCount >= 3, 422, 'Maksimal tiga berita unggulan dapat diterbitkan. Matikan tanda unggulan pada berita lain terlebih dahulu.');
        }

        if ($definition['key'] === 'banner' && ($data['is_active'] ?? false)) {
            $activeCount = Banner::query()
                ->where('is_active', true)
                ->when($record->exists, fn ($query) => $query->where('id', '<>', $record->getKey()))
                ->count();
            abort_if($activeCount >= 5, 422, 'Maksimal lima banner dapat aktif bersamaan. Nonaktifkan banner lain terlebih dahulu.');
        }
    }

    private function applyPublication(Request $request, array $definition, array &$data, string $intent): void
    {
        if (! isset($definition['status'])) {
            return;
        }

        if (($definition['publication_mode'] ?? null) === 'simple') {
            if (! in_array($intent, ['draft', 'publish'], true)) {
                abort(422, 'Untuk APBDes, pilih simpan sebagai draf atau terbitkan.');
            }

            if ($intent === 'publish') {
                abort_unless($request->user()->hasPermission($definition['permission'].'.publish'), 403);
                $budgetYear = $request->route('item')
                    ? $definition['model']::query()->findOrFail($request->route('item'))
                    : null;
                abort_if($budgetYear === null || ! $budgetYear->items()->exists(), 422, 'Tambahkan rincian APBDes sebelum menerbitkan tahun anggaran.');

                $data['status'] = 'published';
                $data['published_at'] = now();
            } else {
                $data['status'] = 'draft';
                $data['published_at'] = null;
            }

            return;
        }

        if (! in_array($intent, ['draft', 'publish', 'schedule', 'archive'], true)) {
            abort(422, 'Pilihan penerbitan tidak dikenal.');
        }

        if ($intent === 'publish' || $intent === 'schedule') {
            abort_unless($request->user()->hasPermission($definition['permission'].'.publish'), 403);
        }

        if ($intent === 'publish') {
            $data['status'] = ContentStatus::Published->value;
            $data['published_at'] = now();
        } elseif ($intent === 'schedule') {
            $publishedAt = $data['published_at'] ?? null;
            validator(['published_at' => $publishedAt], ['published_at' => ['required', 'date', 'after:now']], ['published_at.after' => 'Jadwal terbit harus berada di masa depan.'])->validate();
            $data['status'] = ContentStatus::Scheduled->value;
        } elseif ($intent === 'archive') {
            $data['status'] = ContentStatus::Archived->value;
        } else {
            $data['status'] = ContentStatus::Draft->value;
        }
    }

    private function prepareData(array &$data, array $definition, Model $record): void
    {
        if (isset($definition['slug'])) {
            $slugSourceColumn = $definition['slug'];
            $data['slug'] = Str::slug(($data['slug'] ?? null) ?: ($data[$slugSourceColumn] ?? ''));
        }

        foreach ($definition['sanitize'] ?? [] as $column) {
            if (isset($data[$column])) {
                $data[$column] = app(RichTextSanitizer::class)->sanitize($data[$column]);
            }
        }

        foreach ($definition['fields'] ?? [] as $field) {
            if (($field['type'] ?? '') === 'checkbox' && in_array($field['name'], $record->getFillable(), true)) {
                $data[$field['name']] = (bool) ($data[$field['name']] ?? false);
            }
        }

        if (in_array('excerpt', $record->getFillable(), true) && blank($data['excerpt'] ?? null) && filled($data['content'] ?? null)) {
            $data['excerpt'] = Str::limit(trim(strip_tags($data['content'])), 180);
        }
    }

    private function usesSoftDeletes(string $model): bool
    {
        return in_array(SoftDeletes::class, class_uses_recursive($model), true);
    }

    private function eagerLoads(array $definition): array
    {
        return collect(array_keys($definition['columns'] ?? []))
            ->filter(fn (string $column): bool => str_contains($column, '.'))
            ->map(fn (string $column): string => Str::before($column, '.'))
            ->unique()->values()->all();
    }

    /** @return array<int, string> */
    private function tableColumns(string $model): array
    {
        return Schema::getColumnListing((new $model)->getTable());
    }

    private function recordTitle(Model $record, array $definition): string
    {
        return (string) ($record->getAttribute($definition['title_column'] ?? 'title') ?? 'Tanpa judul');
    }
}
