<?php

namespace App\Http\Controllers\Admin;

use App\Admin\AuditTrail;
use App\BudgetItemType;
use App\Http\Controllers\Controller;
use App\Models\BudgetItem;
use App\Models\BudgetYear;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminBudgetController extends Controller
{
    private const MAX_DEPTH = 2;

    public function show(Request $request, int $year): View
    {
        $budgetYear = BudgetYear::query()->where('year', $year)->firstOrFail();
        $types = [
            BudgetItemType::Income->value => 'Pendapatan',
            BudgetItemType::Expense->value => 'Belanja',
            BudgetItemType::Financing->value => 'Pembiayaan',
        ];
        $filters = $request->validate(['type' => ['nullable', Rule::in(array_keys($types))]], [
            'type.in' => 'Jenis rincian APBDes tidak tersedia.',
        ]);
        $activeType = $filters['type'] ?? BudgetItemType::Income->value;
        abort_unless(array_key_exists($activeType, $types), 404);

        $items = $budgetYear->items()->get();
        $items->load('children');
        $itemsByType = $items->where('type', BudgetItemType::from($activeType));
        $tree = $this->makeTreeRows($itemsByType);
        $summaryTotals = [];
        $summaryRealizations = [];

        foreach (array_keys($types) as $type) {
            $typeTotals = $this->makeTreeRows($items->where('type', BudgetItemType::from($type)))['totals'];
            $summaryTotals[$type] = $typeTotals['budget'];
            $summaryRealizations[$type] = $typeTotals['realization'];
        }
        $parentOptions = collect($tree['rows'])
            ->filter(fn (array $row): bool => $row['depth'] < self::MAX_DEPTH)
            ->mapWithKeys(fn (array $row): array => [
                $row['item']->id => str_repeat('— ', $row['depth']).($row['item']->code ? $row['item']->code.' · ' : '').$row['item']->name,
            ])
            ->all();
        $childrenByParent = $itemsByType->groupBy(fn (BudgetItem $item): int => (int) ($item->parent_id ?? 0));
        $parentOptionsByItem = [];

        foreach ($tree['rows'] as $row) {
            $excludedIds = $this->descendantIds($row['item']->id, $childrenByParent);
            $parentOptionsByItem[$row['item']->id] = collect($tree['rows'])
                ->filter(fn (array $candidate): bool => $candidate['depth'] < self::MAX_DEPTH
                    && $candidate['item']->id !== $row['item']->id
                    && ! in_array($candidate['item']->id, $excludedIds, true))
                ->mapWithKeys(fn (array $candidate): array => [
                    $candidate['item']->id => str_repeat('— ', $candidate['depth']).($candidate['item']->code ? $candidate['item']->code.' · ' : '').$candidate['item']->name,
                ])
                ->all();
        }

        return view('admin.budget', [
            'budgetYear' => $budgetYear,
            'types' => $types,
            'activeType' => $activeType,
            'rows' => $tree['rows'],
            'totals' => $tree['totals'],
            'summaryTotals' => $summaryTotals,
            'summaryRealizations' => $summaryRealizations,
            'overBudgetItems' => $items->filter(fn (BudgetItem $item): bool => $item->children->isEmpty()
                && (float) $item->realization_amount > (float) $item->budget_amount)->values(),
            'parentOptions' => $parentOptions,
            'parentOptionsByItem' => $parentOptionsByItem,
            'otherYears' => BudgetYear::query()->where('year', '<', $budgetYear->year)->orderByDesc('year')->get(),
            'hasItems' => $items->isNotEmpty(),
        ]);
    }

    public function storeItem(Request $request, int $year): RedirectResponse
    {
        $budgetYear = BudgetYear::query()->where('year', $year)->firstOrFail();
        $data = $this->validatedItem($request, $budgetYear);
        $this->ensureValidPlacement($budgetYear, $data);
        $data['sort_order'] ??= (int) $budgetYear->items()
            ->where('type', $data['type'])
            ->where('parent_id', $data['parent_id'])
            ->max('sort_order') + 1;

        $item = $budgetYear->items()->create($data);
        app(AuditTrail::class)->record('create', $item, 'Menambahkan rincian APBDes: '.$item->name, null, $item->getAttributes());

        return redirect()->route('admin.budget.show', ['year' => $year, 'type' => $item->type->value])
            ->with('status', 'Rincian APBDes berhasil ditambahkan.');
    }

    public function updateItem(Request $request, int $year, int $item): RedirectResponse
    {
        $budgetYear = BudgetYear::query()->where('year', $year)->firstOrFail();
        $record = $budgetYear->items()->findOrFail($item);
        $data = $this->validatedItem($request, $budgetYear);
        $this->ensureValidPlacement($budgetYear, $data, $record);
        $oldValues = $record->getAttributes();
        $record->fill($data)->save();

        app(AuditTrail::class)->record('update', $record, 'Mengubah rincian APBDes: '.$record->name, $oldValues, $record->getAttributes());

        return redirect()->route('admin.budget.show', ['year' => $year, 'type' => $record->type->value])
            ->with('status', 'Rincian APBDes berhasil diperbarui.');
    }

    public function destroyItem(int $year, int $item): RedirectResponse
    {
        $budgetYear = BudgetYear::query()->where('year', $year)->firstOrFail();
        $record = $budgetYear->items()->findOrFail($item);
        abort_if($record->children()->exists(), 422, 'Pindahkan atau hapus rincian di bawahnya sebelum menghapus bagian ini.');
        $oldValues = $record->getAttributes();
        $type = $record->type->value;
        $record->delete();

        app(AuditTrail::class)->record('delete', $record, 'Menghapus rincian APBDes: '.$record->name, $oldValues);

        return redirect()->route('admin.budget.show', ['year' => $year, 'type' => $type])
            ->with('status', 'Rincian APBDes berhasil dihapus.');
    }

    public function csvTemplate(): Response
    {
        $stream = fopen('php://temp', 'r+');
        fputcsv($stream, ['type', 'parent_code', 'code', 'name', 'budget_amount', 'realization_amount'], ',', '"', '\\');
        fputcsv($stream, ['income', '', '4', 'PENDAPATAN', '0', '0'], ',', '"', '\\');
        fputcsv($stream, ['income', '4', '4.1', 'Pendapatan Asli Desa', '0', '0'], ',', '"', '\\');
        rewind($stream);
        $contents = "\xEF\xBB\xBF".stream_get_contents($stream);
        fclose($stream);

        return response($contents, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template-apbdes.csv"',
        ]);
    }

    public function previewImport(Request $request, int $year): View
    {
        $budgetYear = BudgetYear::query()->where('year', $year)->firstOrFail();
        $request->validate(['file' => ['required', 'file', 'max:5120']], [
            'file.required' => 'Pilih berkas CSV yang akan diperiksa.',
            'file.max' => 'Ukuran berkas CSV maksimal 5 MB.',
        ]);
        $file = $request->file('file');
        abort_unless($file instanceof UploadedFile && strtolower($file->getClientOriginalExtension()) === 'csv', 422, 'Gunakan berkas dengan format .csv.');

        $rowErrors = [];
        $rows = [];
        $stream = fopen($file->getRealPath(), 'r');
        $header = $stream === false ? false : fgetcsv($stream, null, ',', '"', '\\');
        $expectedHeader = ['type', 'parent_code', 'code', 'name', 'budget_amount', 'realization_amount'];

        if ($stream === false || $header === false) {
            $rowErrors[] = ['row' => 1, 'message' => 'Berkas tidak dapat dibaca atau masih kosong.'];
        } else {
            $header[0] = preg_replace('/^\\xEF\\xBB\\xBF/', '', (string) $header[0]);
            $header = array_map(static fn (string $value): string => strtolower(trim($value)), $header);

            if ($header !== $expectedHeader) {
                $rowErrors[] = ['row' => 1, 'message' => 'Kolom harus mengikuti template: type, parent_code, code, name, budget_amount, realization_amount.'];
            } else {
                $lineNumber = 1;
                while (($columns = fgetcsv($stream, null, ',', '"', '\\')) !== false) {
                    $lineNumber++;
                    if ($columns === [null] || collect($columns)->every(fn (?string $value): bool => blank($value))) {
                        continue;
                    }

                    if (count($rows) >= 5000) {
                        $rowErrors[] = ['row' => $lineNumber, 'message' => 'Berkas dibatasi maksimal 5.000 rincian.'];
                        break;
                    }

                    if (count($columns) !== count($expectedHeader)) {
                        $rowErrors[] = ['row' => $lineNumber, 'message' => 'Jumlah kolom tidak sesuai dengan template.'];

                        continue;
                    }

                    [$type, $parentCode, $code, $name, $budgetAmount, $realizationAmount] = array_map(
                        static fn (?string $value): string => trim((string) $value),
                        $columns,
                    );
                    $row = [
                        'line' => $lineNumber,
                        'type' => $type,
                        'parent_code' => $parentCode !== '' ? $parentCode : null,
                        'code' => $code,
                        'name' => $name,
                        'budget_amount' => $budgetAmount,
                        'realization_amount' => $realizationAmount === '' ? '0' : $realizationAmount,
                    ];

                    if (! in_array($type, array_map(fn (BudgetItemType $itemType): string => $itemType->value, BudgetItemType::cases()), true)) {
                        $rowErrors[] = ['row' => $lineNumber, 'message' => 'Jenis harus income, expense, atau financing.'];
                    }
                    if ($code === '' || mb_strlen($code) > 255) {
                        $rowErrors[] = ['row' => $lineNumber, 'message' => 'Kode wajib diisi dan maksimal 255 karakter.'];
                    }
                    if ($name === '' || mb_strlen($name) > 255) {
                        $rowErrors[] = ['row' => $lineNumber, 'message' => 'Nama wajib diisi dan maksimal 255 karakter.'];
                    }
                    if (! is_numeric($budgetAmount) || (float) $budgetAmount < 0) {
                        $rowErrors[] = ['row' => $lineNumber, 'message' => 'Anggaran harus berupa angka nol atau lebih.'];
                    }
                    if (! is_numeric($row['realization_amount']) || (float) $row['realization_amount'] < 0) {
                        $rowErrors[] = ['row' => $lineNumber, 'message' => 'Realisasi harus berupa angka nol atau lebih.'];
                    }

                    $rows[] = $row;
                }
            }

            fclose($stream);
        }

        if ($budgetYear->items()->exists()) {
            $rowErrors[] = ['row' => 0, 'message' => 'Impor CSV hanya tersedia untuk tahun yang belum memiliki rincian.'];
        }
        if ($rows === [] && $rowErrors === []) {
            $rowErrors[] = ['row' => 0, 'message' => 'Berkas CSV belum berisi rincian untuk diimpor.'];
        }

        $this->validateImportedHierarchy($rows, $rowErrors);
        $previewRows = $this->decorateImportedRows($rows);
        $sessionKey = 'admin-budget-import-'.$year;
        if ($rowErrors === []) {
            $request->session()->put($sessionKey, $rows);
        } else {
            $request->session()->forget($sessionKey);
        }

        return view('admin.budget-import-preview', [
            'budgetYear' => $budgetYear,
            'rows' => $previewRows,
            'rowErrors' => $rowErrors,
            'sessionKey' => $sessionKey,
        ]);
    }

    public function saveImport(Request $request, int $year): RedirectResponse
    {
        $budgetYear = BudgetYear::query()->where('year', $year)->firstOrFail();
        $sessionKey = 'admin-budget-import-'.$year;
        $rows = $request->session()->get($sessionKey);
        abort_unless(is_array($rows) && $rows !== [], 422, 'Pratinjau impor sudah kedaluwarsa. Unggah kembali berkas CSV.');

        DB::transaction(function () use ($budgetYear, $rows): void {
            $lockedYear = BudgetYear::query()->lockForUpdate()->findOrFail($budgetYear->id);
            abort_if($lockedYear->items()->exists(), 422, 'Tahun anggaran sudah memiliki rincian. Muat ulang dan periksa kembali sebelum mengimpor.');

            $remaining = collect($rows)->keyBy(fn (array $row): string => $row['type'].'|'.$row['code']);
            $createdIds = [];
            while ($remaining->isNotEmpty()) {
                $progress = false;

                foreach ($remaining as $key => $row) {
                    $parentKey = $row['parent_code'] === null ? null : $row['type'].'|'.$row['parent_code'];
                    if ($parentKey !== null && ! isset($createdIds[$parentKey])) {
                        continue;
                    }

                    $item = $lockedYear->items()->create([
                        'type' => $row['type'],
                        'parent_id' => $parentKey === null ? null : $createdIds[$parentKey],
                        'code' => $row['code'],
                        'name' => $row['name'],
                        'budget_amount' => $row['budget_amount'],
                        'realization_amount' => $row['realization_amount'],
                        'sort_order' => (int) $lockedYear->items()
                            ->where('type', $row['type'])
                            ->where('parent_id', $parentKey === null ? null : $createdIds[$parentKey])
                            ->max('sort_order') + 1,
                    ]);
                    $createdIds[$key] = $item->id;
                    $remaining->forget($key);
                    $progress = true;
                    app(AuditTrail::class)->record('import', $item, 'Mengimpor rincian APBDes: '.$item->name, null, $item->getAttributes());
                }

                abort_unless($progress, 422, 'Struktur CSV tidak dapat diproses. Periksa kembali kode induk.');
            }
        });

        $request->session()->forget($sessionKey);

        return redirect()->route('admin.budget.show', $year)->with('status', 'Impor selesai. Semua rincian berhasil disimpan.');
    }

    /** @param list<array<string, mixed>> $rows
     * @param  list<array{row: int, message: string}>  $errors
     */
    private function validateImportedHierarchy(array $rows, array &$errors): void
    {
        $rowByCode = [];
        foreach ($rows as $index => $row) {
            if ($row['code'] === '' || ! in_array($row['type'], array_map(fn (BudgetItemType $type): string => $type->value, BudgetItemType::cases()), true)) {
                continue;
            }

            $key = $row['type'].'|'.$row['code'];
            if (isset($rowByCode[$key])) {
                $errors[] = ['row' => $row['line'], 'message' => 'Kode '.$row['code'].' digunakan lebih dari sekali pada jenis rincian ini.'];

                continue;
            }

            $rowByCode[$key] = $index;
        }

        foreach ($rows as $row) {
            if ($row['parent_code'] === null || ! in_array($row['type'], array_map(fn (BudgetItemType $type): string => $type->value, BudgetItemType::cases()), true)) {
                continue;
            }

            $parentKey = $row['type'].'|'.$row['parent_code'];
            if (isset($rowByCode[$parentKey])) {
                continue;
            }

            $sameCodeExists = collect($rowByCode)->keys()->contains(fn (string $key): bool => str_ends_with($key, '|'.$row['parent_code']));
            $errors[] = [
                'row' => $row['line'],
                'message' => $sameCodeExists
                    ? 'Induk '.$row['parent_code'].' harus memakai jenis rincian yang sama.'
                    : 'Kode induk '.$row['parent_code'].' tidak ditemukan di berkas.',
            ];
        }

        $states = [];
        $depths = [];
        $resolveDepth = function (string $key) use (&$resolveDepth, &$states, &$depths, $rowByCode, $rows, &$errors): ?int {
            if (isset($depths[$key])) {
                return $depths[$key];
            }
            if (($states[$key] ?? 0) === 1) {
                $rowIndex = $rowByCode[$key] ?? null;
                $errors[] = ['row' => $rowIndex === null ? 0 : $rows[$rowIndex]['line'], 'message' => 'Terdapat hubungan induk yang membentuk putaran.'];

                return null;
            }
            if (! isset($rowByCode[$key])) {
                return null;
            }

            $states[$key] = 1;
            $row = $rows[$rowByCode[$key]];
            if ($row['parent_code'] === null) {
                $depth = 0;
            } else {
                $parentKey = $row['type'].'|'.$row['parent_code'];
                $parentDepth = $resolveDepth($parentKey);
                if ($parentDepth === null) {
                    $states[$key] = 2;

                    return null;
                }
                $depth = $parentDepth + 1;
            }

            $states[$key] = 2;
            $depths[$key] = $depth;
            if ($depth > self::MAX_DEPTH) {
                $errors[] = ['row' => $row['line'], 'message' => 'Struktur lebih dari tiga tingkat. Pindahkan rincian ke tingkat yang lebih tinggi.'];
            }

            return $depth;
        };

        foreach (array_keys($rowByCode) as $key) {
            $resolveDepth($key);
        }
    }

    /** @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    private function decorateImportedRows(array $rows): array
    {
        $namesByCode = [];
        foreach ($rows as $row) {
            $namesByCode[$row['type'].'|'.$row['code']] = $row['name'];
        }

        return array_map(static function (array $row) use ($namesByCode): array {
            $row['parent_name'] = $row['parent_code'] === null
                ? 'Bagian utama'
                : ($namesByCode[$row['type'].'|'.$row['parent_code']] ?? 'Induk tidak ditemukan');

            return $row;
        }, $rows);
    }

    public function copyStructure(Request $request, int $year): RedirectResponse
    {
        $budgetYear = BudgetYear::query()->where('year', $year)->firstOrFail();
        $data = $request->validate([
            'source_year_id' => ['required', 'integer', Rule::exists('budget_years', 'id')],
        ], [
            'source_year_id.required' => 'Pilih tahun sumber yang akan disalin.',
            'source_year_id.exists' => 'Tahun sumber tidak ditemukan.',
        ]);

        DB::transaction(function () use ($budgetYear, $data): void {
            $lockedYear = BudgetYear::query()->lockForUpdate()->findOrFail($budgetYear->id);
            abort_if($lockedYear->items()->exists(), 422, 'Struktur hanya dapat disalin ke tahun anggaran yang belum memiliki rincian.');
            $sourceYear = BudgetYear::query()->findOrFail($data['source_year_id']);
            abort_if($sourceYear->is($lockedYear), 422, 'Pilih tahun anggaran yang berbeda.');
            abort_if($sourceYear->year >= $lockedYear->year, 422, 'Pilih tahun anggaran yang lebih lama sebagai sumber.');

            $sourceItems = $sourceYear->items()->get();
            abort_if($sourceItems->isEmpty(), 422, 'Tahun sumber belum memiliki struktur untuk disalin.');
            foreach ($sourceItems as $sourceItem) {
                abort_if($this->depthOf($sourceItem, $sourceItems) > self::MAX_DEPTH, 422, 'Struktur sumber melebihi batas tiga tingkat.');
            }

            $remaining = $sourceItems->keyBy('id');
            $createdIds = [];

            while ($remaining->isNotEmpty()) {
                $progress = false;

                foreach ($remaining as $sourceItem) {
                    if ($sourceItem->parent_id !== null && ! isset($createdIds[$sourceItem->parent_id])) {
                        continue;
                    }

                    $copy = $lockedYear->items()->create([
                        'type' => $sourceItem->type->value,
                        'parent_id' => $sourceItem->parent_id === null ? null : $createdIds[$sourceItem->parent_id],
                        'code' => $sourceItem->code,
                        'name' => $sourceItem->name,
                        'budget_amount' => 0,
                        'realization_amount' => 0,
                        'sort_order' => $sourceItem->sort_order,
                    ]);
                    $createdIds[$sourceItem->id] = $copy->id;
                    $remaining->forget($sourceItem->id);
                    $progress = true;

                    app(AuditTrail::class)->record('create', $copy, 'Menyalin struktur APBDes dari tahun '.$sourceYear->year, null, $copy->getAttributes());
                }

                abort_unless($progress, 422, 'Struktur tahun sumber tidak valid dan tidak dapat disalin.');
            }
        });

        return redirect()->route('admin.budget.show', ['year' => $year])
            ->with('status', 'Struktur berhasil disalin. Nilai anggaran dan realisasi dimulai dari Rp0.');
    }

    /** @return array<string, mixed> */
    private function validatedItem(Request $request, BudgetYear $budgetYear): array
    {
        $data = Validator::make($request->all(), [
            'type' => ['required', Rule::in(array_map(fn (BudgetItemType $type): string => $type->value, BudgetItemType::cases()))],
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('budget_items', 'id')->where('budget_year_id', $budgetYear->id)->where('type', $request->input('type')),
            ],
            'code' => ['nullable', 'string', 'max:255'],
            'name' => ['required', 'string', 'max:255'],
            'budget_amount' => ['required', 'numeric', 'min:0'],
            'realization_amount' => ['nullable', 'numeric', 'min:0'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ], [
            'type.required' => 'Pilih kelompok APBDes.',
            'type.in' => 'Pilih kelompok APBDes yang tersedia.',
            'parent_id.exists' => 'Induk harus berasal dari kelompok dan tahun anggaran yang sama.',
            'name.required' => 'Nama rincian wajib diisi.',
            'budget_amount.required' => 'Anggaran wajib diisi.',
            'budget_amount.numeric' => 'Anggaran harus berupa angka.',
            'budget_amount.min' => 'Anggaran tidak boleh kurang dari Rp0.',
            'realization_amount.numeric' => 'Realisasi harus berupa angka.',
            'realization_amount.min' => 'Realisasi tidak boleh kurang dari Rp0.',
        ], [
            'name' => 'Nama rincian',
            'budget_amount' => 'Anggaran',
            'realization_amount' => 'Realisasi',
        ])->validate();

        $data['realization_amount'] = $data['realization_amount'] ?? 0;

        return $data;
    }

    /** @param array<string, mixed> $data */
    private function ensureValidPlacement(BudgetYear $budgetYear, array $data, ?BudgetItem $record = null): void
    {
        $items = $budgetYear->items()->get();
        $childrenByParent = $items->groupBy(fn (BudgetItem $item): int => (int) ($item->parent_id ?? 0));
        $parentId = $data['parent_id'] ?? null;
        $parent = $parentId === null ? null : $items->firstWhere('id', (int) $parentId);

        if ($record && $record->children()->exists() && $record->type->value !== $data['type']) {
            throw ValidationException::withMessages(['type' => 'Kelompok tidak dapat diubah karena rincian ini sudah memiliki anak.']);
        }

        if ($record && $parent && in_array($record->id, $this->descendantIds($parent->id, $childrenByParent), true)) {
            throw ValidationException::withMessages(['parent_id' => 'Rincian tidak dapat dipindahkan ke bawah salah satu anaknya.']);
        }

        $newDepth = $parent === null ? 0 : $this->depthOf($parent, $items) + 1;
        $subtreeHeight = $record === null ? 0 : $this->subtreeHeight($record->id, $childrenByParent);

        if ($newDepth + $subtreeHeight > self::MAX_DEPTH) {
            throw ValidationException::withMessages(['parent_id' => 'Struktur APBDes dibatasi sampai tiga tingkat. Pilih induk yang lebih tinggi.']);
        }
    }

    /** @param Collection<int, BudgetItem> $items */
    private function depthOf(BudgetItem $item, Collection $items): int
    {
        $depth = 0;
        $parentId = $item->parent_id;
        $visited = [$item->id => true];

        while ($parentId !== null) {
            abort_if(isset($visited[$parentId]), 422, 'Struktur APBDes memiliki hubungan induk yang berulang.');
            $visited[$parentId] = true;
            $parent = $items->firstWhere('id', $parentId);
            abort_if($parent === null, 422, 'Induk rincian tidak ditemukan pada tahun anggaran ini.');
            $depth++;
            $parentId = $parent->parent_id;
        }

        return $depth;
    }

    /** @param SupportCollection<int, SupportCollection<int, BudgetItem>> $childrenByParent
     * @return list<int>
     */
    private function descendantIds(int $itemId, SupportCollection $childrenByParent): array
    {
        $descendants = [];
        $children = $childrenByParent->get($itemId, collect());

        foreach ($children as $child) {
            $descendants[] = $child->id;
            $descendants = array_merge($descendants, $this->descendantIds($child->id, $childrenByParent));
        }

        return $descendants;
    }

    /** @param SupportCollection<int, SupportCollection<int, BudgetItem>> $childrenByParent */
    private function subtreeHeight(int $itemId, SupportCollection $childrenByParent): int
    {
        $children = $childrenByParent->get($itemId, collect());
        if ($children->isEmpty()) {
            return 0;
        }

        return 1 + $children->max(fn (BudgetItem $child): int => $this->subtreeHeight($child->id, $childrenByParent));
    }

    /** @param Collection<int, BudgetItem> $items
     * @return array{rows: list<array{item: BudgetItem, depth: int, budget_total: float, realization_total: float}>, totals: array<string, float>}
     */
    private function makeTreeRows(Collection $items): array
    {
        $childrenByParent = $items->groupBy(fn (BudgetItem $item): int => (int) ($item->parent_id ?? 0));
        $rows = [];
        $visit = function (int $parentId, int $depth) use (&$visit, &$rows, $childrenByParent): array {
            $budgetTotal = 0.0;
            $realizationTotal = 0.0;
            $count = 0;

            foreach ($childrenByParent->get($parentId, collect()) as $item) {
                $rowIndex = count($rows);
                $rows[] = ['item' => $item, 'depth' => $depth, 'budget_total' => 0.0, 'realization_total' => 0.0];
                $childTotals = $visit($item->id, $depth + 1);
                $hasChildren = $childTotals['count'] > 0;
                $itemBudget = $hasChildren ? $childTotals['budget'] : (float) $item->budget_amount;
                $itemRealization = $hasChildren ? $childTotals['realization'] : (float) $item->realization_amount;
                $rows[$rowIndex]['budget_total'] = $itemBudget;
                $rows[$rowIndex]['realization_total'] = $itemRealization;
                $budgetTotal += $itemBudget;
                $realizationTotal += $itemRealization;
                $count++;
            }

            return ['budget' => $budgetTotal, 'realization' => $realizationTotal, 'count' => $count];
        };

        $totals = $visit(0, 0);

        return [
            'rows' => $rows,
            'totals' => [
                'budget' => $totals['budget'],
                'realization' => $totals['realization'],
            ],
        ];
    }
}
