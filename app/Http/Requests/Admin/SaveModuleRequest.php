<?php

namespace App\Http\Requests\Admin;

use App\Admin\AdminModuleRegistry;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class SaveModuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $moduleKey = (string) $this->route('module');

        if (! $user instanceof User || ! $user->is_active || $moduleKey === '') {
            return false;
        }

        $definition = app(AdminModuleRegistry::class)->get($moduleKey);
        $ability = $this->route()?->getActionMethod() === 'store' ? 'create' : 'update';

        if (! $user->hasPermission($definition['permission'].'.'.$ability)) {
            return false;
        }

        return ! in_array($this->input('intent'), ['publish', 'schedule'], true)
            || $user->hasPermission($definition['permission'].'.publish');
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        $definition = app(AdminModuleRegistry::class)->get((string) $this->route('module'));
        $model = $definition['model'];
        $columns = Schema::getColumnListing((new $model)->getTable());
        $record = isset($definition['model']) && is_numeric($this->route('item'))
            ? $model::query()->find($this->route('item'))
            : null;
        $rules = [];

        foreach ($definition['fields'] ?? [] as $field) {
            if (($field['type'] ?? '') === 'tags') {
                $rules[$field['name']] = ['nullable', 'array'];
                $rules[$field['name'].'.*'] = ['integer', 'distinct', Rule::exists('tags', 'id')];

                continue;
            }

            if (! in_array($field['name'], $columns, true)) {
                continue;
            }

            $fieldRules = array_values($field['rules'] ?? ['nullable']);
            if (($field['required'] ?? false) && ! in_array('required', $fieldRules, true)) {
                array_unshift($fieldRules, 'required');
            }

            if (($field['type'] ?? '') === 'slug') {
                $fieldRules[] = Rule::unique((new $model)->getTable(), 'slug')->ignore($record?->getKey());
            }

            if (($field['unique'] ?? false) === true) {
                $fieldRules[] = Rule::unique((new $model)->getTable(), $field['name'])->ignore($record?->getKey());
            }

            if (($field['type'] ?? '') === 'category') {
                $fieldRules[] = Rule::exists('categories', 'id')->where('type', $field['category_type'] ?? $definition['category_type'] ?? 'post');
            }

            if (($field['type'] ?? '') === 'media') {
                $mediaRule = Rule::exists('media', 'id');
                if (in_array($field['name'], ['file_media_id', 'form_media_id'], true)) {
                    $mediaRule->where('mime_type', 'application/pdf');
                } elseif (in_array($field['name'], ['thumbnail_media_id', 'cover_media_id', 'media_id', 'photo_media_id'], true)) {
                    $mediaRule->where(fn ($query) => $query->where('mime_type', 'like', 'image/%'));
                }
                $fieldRules[] = $mediaRule;
            }

            if (($field['type'] ?? '') === 'official') {
                $fieldRules[] = Rule::exists('village_officials', 'id');
            }

            $rules[$field['name']] = $fieldRules;
        }

        if ($this->route('module') === 'layanan') {
            $rules += [
                'requirements' => ['nullable', 'array', 'max:100'],
                'requirements.*' => ['array'],
                'requirements.*.requirement' => ['nullable', 'string', 'max:255'],
                'requirements.*.is_required' => ['nullable', 'boolean'],
                'steps' => ['nullable', 'array', 'max:100'],
                'steps.*' => ['array'],
                'steps.*.title' => ['nullable', 'string', 'max:255'],
                'steps.*.description' => ['nullable', 'string', 'max:2000'],
            ];
        }

        return $rules;
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        $definition = app(AdminModuleRegistry::class)->get((string) $this->route('module'));

        return collect($definition['fields'] ?? [])
            ->mapWithKeys(fn (array $field): array => [$field['name'] => $field['label']])
            ->all();
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'string' => ':attribute harus berupa teks.',
            'integer' => ':attribute harus berupa angka bulat.',
            'numeric' => ':attribute harus berupa angka.',
            'date' => 'Isi :attribute dengan tanggal yang benar.',
            'exists' => 'Pilihan :attribute tidak tersedia. Pilih data yang masih aktif.',
            'unique' => ':attribute sudah digunakan. Gunakan alamat tautan lain.',
            'max' => ':attribute terlalu panjang.',
        ];
    }

    public function withValidator(ValidatorContract $validator): void
    {
        $validator->after(function (ValidatorContract $validator): void {
            if ($this->route('module') === 'agenda') {
                $start = $this->input('start_at');
                $end = $this->input('end_at');
                if (filled($start) && filled($end) && strtotime((string) $start) !== false && strtotime((string) $end) !== false
                    && strtotime((string) $end) < strtotime((string) $start)) {
                    $validator->errors()->add('end_at', 'Waktu selesai tidak boleh lebih awal daripada waktu mulai.');
                }
            }

            if ($this->route('module') === 'layanan') {
                foreach ((array) $this->input('requirements', []) as $index => $requirement) {
                    if (collect((array) $requirement)->contains(fn (mixed $value): bool => filled($value))
                        && blank($requirement['requirement'] ?? null)) {
                        $validator->errors()->add("requirements.{$index}.requirement", 'Nama persyaratan wajib diisi bila baris ini digunakan.');
                    }
                }
                foreach ((array) $this->input('steps', []) as $index => $step) {
                    if (collect((array) $step)->contains(fn (mixed $value): bool => filled($value)) && blank($step['title'] ?? null)) {
                        $validator->errors()->add("steps.{$index}.title", 'Judul langkah wajib diisi bila baris ini digunakan.');
                    }
                }
            }
        });
    }
}
