<?php

namespace App\Http\Controllers\Admin;

use App\Admin\AuditTrail;
use App\Http\Controllers\Controller;
use App\Models\StatisticCategory;
use App\Models\StatisticItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminStatisticsController extends Controller
{
    public function show(Request $request, StatisticCategory $category): View
    {
        $year = $request->integer('year', (int) ($category->items()->max('year') ?? now()->year));
        abort_unless($year >= 1900 && $year <= 2100, 404);
        // MySQL menolak ORDER BY pada kolom yang tidak masuk SELECT saat DISTINCT dipakai.
        $years = $category->items()->reorder()->select('year')->distinct()->orderByDesc('year')->pluck('year');

        return view('admin.statistics-data', [
            'category' => $category,
            'year' => $year,
            'years' => $years,
            'items' => $category->items()->where('year', $year)->orderBy('sort_order')->orderBy('label')->get(),
            'importPreview' => session()->get($this->importSessionKey($category)),
        ]);
    }

    public function update(Request $request, StatisticCategory $category): RedirectResponse
    {
        $data = $request->validate([
            'year' => ['required', 'integer', 'between:1900,2100'],
            'items' => ['nullable', 'array', 'max:1000'],
            'items.*.id' => ['nullable', 'integer'],
            'items.*.label' => ['nullable', 'string', 'max:255'],
            'items.*.value' => ['nullable', 'numeric', 'min:0', 'max:99999999999999.99'],
            'delete_ids' => ['nullable', 'array', 'max:1000'],
            'delete_ids.*' => ['integer'],
        ], [
            'year.required' => 'Pilih tahun data statistik.',
            'items.*.value.numeric' => 'Nilai statistik harus berupa angka.',
            'items.*.value.min' => 'Nilai statistik tidak boleh kurang dari nol.',
            'items.*.label.max' => 'Nama data maksimal 255 karakter.',
        ]);

        $year = (int) $data['year'];
        $rows = $this->validatedRows($data['items'] ?? []);
        $existing = $category->items()->where('year', $year)->get()->keyBy('id');
        $rowIds = array_values(array_filter(array_map(static fn (array $row): ?int => isset($row['id']) ? (int) $row['id'] : null, $rows)));
        $deleteIds = array_values(array_unique(array_map('intval', $data['delete_ids'] ?? [])));

        abort_unless(count($rowIds) === count(array_unique($rowIds)), 422, 'Baris data terpilih berulang. Muat ulang halaman sebelum menyimpan.');
        foreach (array_merge($rowIds, $deleteIds) as $itemId) {
            abort_unless($existing->has($itemId), 404, 'Data statistik tidak ditemukan pada kategori dan tahun ini.');
        }
        abort_if(array_intersect($rowIds, $deleteIds) !== [], 422, 'Satu data tidak dapat diubah dan dihapus sekaligus.');

        DB::transaction(function () use ($category, $year, $rows, $deleteIds, $existing): void {
            foreach ($deleteIds as $itemId) {
                $item = $existing->get($itemId);
                app(AuditTrail::class)->record('delete', $item, 'Menghapus data statistik '.$item->label.' tahun '.$year, ['label' => $item->label, 'value' => $item->value]);
                $item->delete();
            }

            $sortOrder = 0;
            foreach ($rows as $row) {
                $label = trim((string) ($row['label'] ?? ''));
                if ($label === '' && blank($row['value'] ?? null)) {
                    continue;
                }

                $sortOrder++;
                $item = isset($row['id']) ? $existing->get((int) $row['id']) : new StatisticItem;
                $oldValue = $item->exists ? ['label' => $item->label, 'value' => $item->value] : null;
                $item->fill([
                    'statistic_category_id' => $category->id,
                    'year' => $year,
                    'label' => $label,
                    'value' => $row['value'],
                    'sort_order' => $sortOrder,
                ])->save();
                app(AuditTrail::class)->record(
                    $oldValue === null ? 'create' : 'update',
                    $item,
                    ($oldValue === null ? 'Menambahkan' : 'Mengubah').' data statistik '.$label.' tahun '.$year,
                    $oldValue,
                    ['label' => $item->label, 'value' => $item->value],
                );
            }
        });

        return redirect()->route('admin.statistics.data', ['category' => $category->id, 'year' => $year])
            ->with('status', 'Data statistik berhasil disimpan.');
    }

    public function copyPreviousYear(Request $request, StatisticCategory $category): RedirectResponse
    {
        $data = $request->validate([
            'source_year' => ['required', 'integer', 'between:1900,2100'],
            'target_year' => ['required', 'integer', 'between:1900,2100', 'different:source_year'],
        ], ['target_year.different' => 'Pilih tahun tujuan yang berbeda dari tahun sumber.']);
        $sourceYear = (int) $data['source_year'];
        $targetYear = (int) $data['target_year'];
        $sourceItems = $category->items()->where('year', $sourceYear)->orderBy('sort_order')->get();
        abort_if($sourceItems->isEmpty(), 422, 'Belum ada data pada tahun sumber yang dipilih.');
        abort_if($category->items()->where('year', $targetYear)->exists(), 422, 'Tahun tujuan sudah memiliki data. Pilih tahun lain.');

        DB::transaction(function () use ($category, $sourceItems, $sourceYear, $targetYear): void {
            foreach ($sourceItems as $sourceItem) {
                $item = $category->items()->create([
                    'year' => $targetYear,
                    'label' => $sourceItem->label,
                    'value' => $sourceItem->value,
                    'sort_order' => $sourceItem->sort_order,
                ]);
                app(AuditTrail::class)->record('create', $item, 'Menyalin data statistik '.$item->label.' dari tahun '.$sourceYear.' ke '.$targetYear, null, ['label' => $item->label, 'value' => $item->value]);
            }
        });

        return redirect()->route('admin.statistics.data', ['category' => $category->id, 'year' => $targetYear])
            ->with('status', 'Data tahun '.$sourceYear.' disalin ke '.$targetYear.'. Periksa kembali setiap nilai.');
    }

    public function csvTemplate(): StreamedResponse
    {
        return response()->streamDownload(static function (): void {
            $stream = fopen('php://output', 'w');
            fputcsv($stream, ['label', 'value']);
            fputcsv($stream, ['Contoh: Jumlah penduduk', '1250']);
            fclose($stream);
        }, 'template-statistik.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function previewImport(Request $request, StatisticCategory $category): View
    {
        $data = $request->validate([
            'year' => ['required', 'integer', 'between:1900,2100'],
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ], [
            'file.required' => 'Pilih berkas CSV yang akan diperiksa.',
            'file.mimes' => 'Berkas harus berupa CSV atau TXT.',
            'file.max' => 'Ukuran berkas maksimal 2 MB.',
        ]);
        /** @var UploadedFile $file */
        $file = $data['file'];
        $preview = $this->parseCsv($file);
        $preview['year'] = (int) $data['year'];
        session()->put($this->importSessionKey($category), $preview);

        return $this->show($request->merge(['year' => $data['year']]), $category)
            ->with('importPreview', $preview);
    }

    public function saveImport(StatisticCategory $category): RedirectResponse
    {
        $preview = session()->get($this->importSessionKey($category));
        abort_unless(is_array($preview) && is_array($preview['rows'] ?? null), 422, 'Pratinjau impor sudah kedaluwarsa. Periksa ulang berkas CSV.');
        abort_if(($preview['errors'] ?? []) !== [], 422, 'Perbaiki semua kesalahan pada pratinjau sebelum menyimpan.');

        $year = (int) $preview['year'];
        DB::transaction(function () use ($category, $preview, $year): void {
            $category->items()->where('year', $year)->delete();
            foreach ($preview['rows'] as $sortOrder => $row) {
                $item = $category->items()->create([
                    'year' => $year,
                    'label' => $row['label'],
                    'value' => $row['value'],
                    'sort_order' => $sortOrder + 1,
                ]);
                app(AuditTrail::class)->record('import', $item, 'Mengimpor data statistik '.$item->label.' tahun '.$year, null, ['label' => $item->label, 'value' => $item->value]);
            }
        });
        session()->forget($this->importSessionKey($category));

        return redirect()->route('admin.statistics.data', ['category' => $category->id, 'year' => $year])
            ->with('status', 'Data CSV berhasil menggantikan data tahun '.$year.'.');
    }

    /** @param array<int, array<string, mixed>> $rows
     * @return array<int, array<string, mixed>>
     */
    private function validatedRows(array $rows): array
    {
        $normalizedRows = [];
        $seenLabels = [];
        $errors = [];
        foreach ($rows as $index => $row) {
            $label = trim((string) ($row['label'] ?? ''));
            $value = $row['value'] ?? null;
            if ($label === '' && blank($value)) {
                continue;
            }
            if ($label === '') {
                $errors['items.'.$index.'.label'] = 'Isi nama untuk data yang memiliki nilai.';
            }
            if (blank($value)) {
                $errors['items.'.$index.'.value'] = 'Isi nilai untuk '.$label.'.';
            }
            $normalizedLabel = mb_strtolower($label);
            if ($label !== '' && isset($seenLabels[$normalizedLabel])) {
                $errors['items.'.$index.'.label'] = 'Nama data harus berbeda dalam satu tahun.';
            }
            if ($label !== '') {
                $seenLabels[$normalizedLabel] = true;
            }
            $normalizedRows[] = $row + ['label' => $label];
            $normalizedRows[array_key_last($normalizedRows)]['label'] = $label;
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $normalizedRows;
    }

    /** @return array{rows: array<int, array{label: string, value: float}>, errors: array<int, string>} */
    private function parseCsv(UploadedFile $file): array
    {
        $stream = fopen($file->getRealPath(), 'rb');
        if ($stream === false) {
            throw ValidationException::withMessages(['file' => 'Berkas CSV tidak dapat dibaca.']);
        }

        $header = fgetcsv($stream);
        if (is_array($header) && isset($header[0])) {
            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]) ?? $header[0];
        }
        if ($header !== ['label', 'value']) {
            fclose($stream);

            return ['rows' => [], 'errors' => ['Baris pertama harus berisi kolom label,value.']];
        }

        $rows = [];
        $errors = [];
        $seenLabels = [];
        $line = 1;
        while (($columns = fgetcsv($stream)) !== false) {
            $line++;
            if ($columns === [null] || $columns === []) {
                continue;
            }
            $label = trim((string) ($columns[0] ?? ''));
            $rawValue = trim((string) ($columns[1] ?? ''));
            if ($label === '' || $rawValue === '' || ! is_numeric($rawValue) || (float) $rawValue < 0) {
                $errors[] = 'Baris '.$line.': isi nama data dan nilai angka nol atau lebih.';

                continue;
            }
            $key = mb_strtolower($label);
            if (isset($seenLabels[$key])) {
                $errors[] = 'Baris '.$line.': nama data berulang dengan baris '.$seenLabels[$key].'.';

                continue;
            }
            if (count($rows) >= 1000) {
                $errors[] = 'Berkas berisi lebih dari 1.000 baris data.';
                break;
            }
            $seenLabels[$key] = $line;
            $rows[] = ['label' => $label, 'value' => (float) $rawValue];
        }
        fclose($stream);

        if ($rows === [] && $errors === []) {
            $errors[] = 'Berkas CSV belum memiliki baris data.';
        }

        return ['rows' => $rows, 'errors' => $errors];
    }

    private function importSessionKey(StatisticCategory $category): string
    {
        return 'admin-statistics-import-'.$category->id;
    }
}
