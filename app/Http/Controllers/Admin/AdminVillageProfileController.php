<?php

namespace App\Http\Controllers\Admin;

use App\Admin\AuditTrail;
use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Models\VillageProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminVillageProfileController extends Controller
{
    public function edit(Request $request): View
    {
        $filters = $request->validate(['tab' => ['nullable', Rule::in(['history', 'vision-mission', 'geography', 'demography'])]], [
            'tab.in' => 'Bagian profil yang dipilih tidak tersedia.',
        ]);
        $activeTab = $filters['tab'] ?? 'history';

        return view('admin.village-profile', [
            'profile' => VillageProfile::query()->where('singleton_key', 'main')->first() ?? new VillageProfile,
            'activeTab' => $activeTab,
            'maps' => Media::query()->where('mime_type', 'like', 'image/%')->latest()->limit(200)->pluck('original_name', 'id'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $tab = (string) $request->input('tab');
        $rules = match ($tab) {
            'history' => ['history' => ['nullable', 'string', 'max:50000']],
            'vision-mission' => [
                'vision' => ['nullable', 'string', 'max:10000'],
                'mission' => ['nullable', 'string', 'max:30000'],
            ],
            'geography' => [
                'area_size_ha' => ['nullable', 'numeric', 'min:0'],
                'boundary_north' => ['nullable', 'string', 'max:255'],
                'boundary_south' => ['nullable', 'string', 'max:255'],
                'boundary_east' => ['nullable', 'string', 'max:255'],
                'boundary_west' => ['nullable', 'string', 'max:255'],
                'altitude' => ['nullable', 'integer', 'min:0'],
                'climate_notes' => ['nullable', 'string', 'max:10000'],
                'geography_description' => ['nullable', 'string', 'max:30000'],
                'boundary_map_media_id' => ['nullable', 'integer', Rule::exists('media', 'id')],
            ],
            'demography' => ['demography_description' => ['nullable', 'string', 'max:10000']],
            default => abort(422, 'Bagian profil yang dipilih tidak dikenal.'),
        };

        $data = $request->validate($rules, [
            'area_size_ha.numeric' => 'Luas wilayah harus berupa angka.',
            'area_size_ha.min' => 'Luas wilayah tidak boleh kurang dari 0.',
            'altitude.integer' => 'Ketinggian harus berupa angka bulat.',
            'boundary_map_media_id.exists' => 'Pilih gambar peta yang tersedia di Pustaka Media.',
        ], [
            'area_size_ha' => 'Luas wilayah',
            'boundary_map_media_id' => 'Peta batas desa',
            'demography_description' => 'Narasi demografi',
            'geography_description' => 'Keterangan geografis',
            'history' => 'Sejarah desa',
            'mission' => 'Misi desa',
            'vision' => 'Visi desa',
        ]);

        $profile = VillageProfile::query()->firstOrNew(['singleton_key' => 'main']);
        $oldValues = collect($data)->keys()->mapWithKeys(fn (string $key): array => [$key => $profile->getAttribute($key)])->all();
        $profile->fill($data)->save();

        app(AuditTrail::class)->record('update', $profile, 'Memperbarui profil desa pada bagian '.str_replace('-', ' ', $tab), $oldValues, $data);

        return redirect()->route('admin.village-profile.edit', ['tab' => $tab])->with('status', 'Profil desa berhasil diperbarui.');
    }
}
