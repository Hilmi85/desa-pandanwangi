<?php

namespace App\Http\Controllers\Admin;

use App\Admin\AuditTrail;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ContactMessage;
use App\Models\Media;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\SiteSetting;
use App\Models\User;
use App\PublicSiteData;
use App\SafePublicUrl;
use App\SettingType;
use Database\Seeders\SiteSettingsSeeder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminUtilityController extends Controller
{
    private const SETTING_LABELS = [
        'village_name' => 'Nama desa', 'tagline' => 'Slogan desa', 'logo_media_id' => 'Logo desa',
        'favicon_media_id' => 'Favicon', 'address' => 'Alamat kantor desa', 'whatsapp' => 'Nomor WhatsApp',
        'phone' => 'Nomor telepon', 'email' => 'Alamat email', 'service_hours' => 'Jam pelayanan',
        'map_lat' => 'Garis lintang peta', 'map_lng' => 'Garis bujur peta', 'map_embed_url' => 'Tautan peta',
        'facebook_url' => 'Facebook', 'instagram_url' => 'Instagram', 'youtube_url' => 'YouTube',
        'tiktok_url' => 'TikTok', 'seo_title' => 'Judul website di mesin pencari',
        'seo_description' => 'Deskripsi website di mesin pencari', 'og_image_media_id' => 'Gambar saat dibagikan',
        'welcome_title' => 'Judul sambutan', 'welcome_text' => 'Isi sambutan', 'head_name' => 'Nama kepala desa',
        'head_photo_media_id' => 'Foto kepala desa', 'primary_color' => 'Warna utama website', 'maintenance_mode' => 'Mode pemeliharaan',
        'footer_text' => 'Teks footer', 'whatsapp_float_enabled' => 'Tampilkan tombol WhatsApp',
        'whatsapp_default_message' => 'Pesan WhatsApp bawaan',
    ];

    private const SETTING_GROUPS = [
        'identity' => 'Identitas',
        'contact' => 'Kontak dan jam pelayanan',
        'social' => 'Media sosial',
        'seo' => 'SEO dan berbagi tautan',
        'appearance' => 'Beranda dan tampilan',
    ];

    private const SERVICE_DAYS = [
        'monday' => 'Senin', 'tuesday' => 'Selasa', 'wednesday' => 'Rabu', 'thursday' => 'Kamis',
        'friday' => 'Jumat', 'saturday' => 'Sabtu', 'sunday' => 'Minggu',
    ];

    public function settings(): View
    {
        $settingsByGroup = SiteSetting::query()->orderBy('key')->get()->groupBy(fn (SiteSetting $setting): string => $setting->group->value);
        $groups = collect(self::SETTING_GROUPS)->map(fn (string $label, string $key): array => [
            'key' => $key,
            'label' => $label,
            'settings' => $settingsByGroup->get($key, collect()),
        ])->values();

        return view('admin.utility', [
            'title' => 'Pengaturan Situs',
            'kind' => 'settings',
            'settingGroups' => $groups,
            'settingLabels' => self::SETTING_LABELS,
            'imageMedia' => Media::query()->where('mime_type', 'like', 'image/%')->latest()->limit(200)->get(),
            'serviceHours' => json_decode((string) SiteSetting::query()->where('key', 'service_hours')->value('value'), true) ?: [],
        ]);
    }

    public function saveSettings(Request $request): RedirectResponse
    {
        $submittedSettings = $request->input('settings');
        abort_unless(is_array($submittedSettings) && $submittedSettings !== [], 422, 'Pilih pengaturan yang akan disimpan.');
        abort_if(collect(array_keys($submittedSettings))->contains(fn (mixed $id): bool => ! ctype_digit((string) $id)), 422, 'Daftar pengaturan tidak valid. Muat ulang halaman.');

        $settings = SiteSetting::query()->whereKey(array_map('intval', array_keys($submittedSettings)))->get()->keyBy('id');
        abort_unless($settings->count() === count($submittedSettings), 422, 'Daftar pengaturan berubah. Muat ulang halaman sebelum menyimpan.');

        $updates = [];
        $oldValues = [];
        $newValues = [];
        foreach ($submittedSettings as $id => $rawValue) {
            $setting = $settings->get((int) $id);
            $validated = $this->validateSettingValue($setting, $rawValue);

            $value = match ($setting->type) {
                SettingType::Bool => filter_var($validated, FILTER_VALIDATE_BOOLEAN) ? 'true' : 'false',
                SettingType::Image => filled($validated) ? (string) $validated : null,
                SettingType::Json => json_encode(
                    $setting->key === 'service_hours' ? $this->normalizeServiceHours($validated) : $validated,
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
                ),
                SettingType::Text => $this->normalizeTextSetting($setting, $validated),
            };

            $updates[(int) $id] = $value;
            $oldValues[$setting->key] = $setting->value;
            $newValues[$setting->key] = $value;
        }

        DB::transaction(function () use ($settings, $updates): void {
            foreach ($updates as $id => $value) {
                $settings->get($id)->forceFill(['value' => $value])->save();
            }
        });

        app(AuditTrail::class)->record('settings_updated', SiteSetting::class, 'Mengubah pengaturan situs', $oldValues, $newValues);

        return back()->with('status', 'Pengaturan situs berhasil disimpan.');
    }

    private function validateSettingValue(SiteSetting $setting, mixed $rawValue): mixed
    {
        $attribute = 'settings.'.$setting->id;
        $label = self::SETTING_LABELS[$setting->key] ?? str($setting->key)->replace('_', ' ')->title()->toString();
        $rules = match ($setting->type) {
            SettingType::Bool => [$attribute => ['required', 'in:true,false,1,0']],
            SettingType::Image => [$attribute => ['nullable', 'integer', Rule::exists('media', 'id')->where(fn ($query) => $query->where('mime_type', 'like', 'image/%'))]],
            SettingType::Json => $setting->key === 'service_hours'
                ? $this->serviceHoursRules($attribute)
                : [$attribute => ['required', 'string', 'json', 'max:10000']],
            SettingType::Text => [$attribute => $this->textSettingRules($setting)],
        };
        $validator = Validator::make(['settings' => [$setting->id => $rawValue]], $rules, [
            $attribute.'.required' => $label.' wajib diisi.',
            $attribute.'.email' => 'Isi '.$label.' dengan alamat email yang benar.',
            $attribute.'.url' => 'Isi '.$label.' dengan tautan yang benar.',
            $attribute.'.json' => 'Isi '.$label.' dengan data JSON yang benar.',
            $attribute.'.exists' => 'Pilih berkas gambar yang tersedia di Pustaka Media.',
            $attribute.'.regex' => 'Isi '.$label.' dengan format yang benar.',
            $attribute.'.numeric' => 'Isi '.$label.' dengan angka yang benar.',
            $attribute.'.between' => 'Nilai '.$label.' berada di luar batas yang diperbolehkan.',
            'date_format' => 'Pilih waktu dengan format jam dan menit yang benar.',
        ], [$attribute => $label]);

        if ($setting->key === 'service_hours') {
            $validator->after(function ($validator) use ($attribute, $rawValue, $label): void {
                if (! is_array($rawValue)) {
                    return;
                }

                foreach (array_keys(self::SERVICE_DAYS) as $day) {
                    $hours = $rawValue[$day] ?? [];
                    if (! is_array($hours) || filter_var($hours['closed'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                        continue;
                    }

                    if (blank($hours['open'] ?? null) && blank($hours['close'] ?? null)) {
                        continue;
                    }

                    if (blank($hours['open'] ?? null)) {
                        $validator->errors()->add($attribute.'.'.$day.'.open', 'Isi jam buka untuk '.$label.' ('.self::SERVICE_DAYS[$day].').');
                    }
                    if (blank($hours['close'] ?? null)) {
                        $validator->errors()->add($attribute.'.'.$day.'.close', 'Isi jam tutup untuk '.$label.' ('.self::SERVICE_DAYS[$day].').');
                    }
                    if (is_string($hours['open'] ?? null) && is_string($hours['close'] ?? null) && filled($hours['open']) && filled($hours['close']) && $hours['close'] <= $hours['open']) {
                        $validator->errors()->add($attribute.'.'.$day.'.close', 'Jam tutup harus lebih akhir daripada jam buka.');
                    }
                }
            });
        }

        return data_get($validator->validate(), $attribute);
    }

    /** @param array<string, array{closed: mixed, open?: string|null, close?: string|null}> $hours */
    private function normalizeServiceHours(array $hours): array
    {
        $normalized = [];
        foreach (array_keys(self::SERVICE_DAYS) as $day) {
            $dayHours = $hours[$day] ?? [];
            $isClosed = filter_var($dayHours['closed'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $open = filled($dayHours['open'] ?? null) ? $dayHours['open'] : null;
            $close = filled($dayHours['close'] ?? null) ? $dayHours['close'] : null;
            if (! $isClosed && $open === null && $close === null) {
                continue;
            }

            $normalized[$day] = ['closed' => $isClosed, 'open' => $open, 'close' => $close];
        }

        return $normalized;
    }

    /** @return array<string, array<int, string>> */
    private function serviceHoursRules(string $attribute): array
    {
        $rules = [$attribute => ['required', 'array:'.implode(',', array_keys(self::SERVICE_DAYS))]];
        foreach (array_keys(self::SERVICE_DAYS) as $day) {
            $rules[$attribute.'.'.$day] = ['required', 'array:closed,open,close'];
            $rules[$attribute.'.'.$day.'.closed'] = ['required', 'boolean'];
            $rules[$attribute.'.'.$day.'.open'] = ['nullable', 'date_format:H:i'];
            $rules[$attribute.'.'.$day.'.close'] = ['nullable', 'date_format:H:i'];
        }

        return $rules;
    }

    /** @return array<int, string> */
    private function textSettingRules(SiteSetting $setting): array
    {
        $baseRules = ['nullable', 'string', 'max:10000'];

        return array_merge($baseRules, match ($setting->key) {
            'village_name' => ['required', 'max:255'],
            'email' => ['email'],
            'map_embed_url', 'facebook_url', 'instagram_url', 'youtube_url', 'tiktok_url' => ['url', 'max:2048'],
            'whatsapp', 'phone' => ['regex:/^[0-9+() -]{7,25}$/'],
            'map_lat' => ['numeric', 'between:-90,90'],
            'map_lng' => ['numeric', 'between:-180,180'],
            'primary_color' => ['regex:/^#[0-9A-Fa-f]{6}$/'],
            default => [],
        });
    }

    private function normalizeTextSetting(SiteSetting $setting, ?string $value): ?string
    {
        if ($setting->key === 'whatsapp' && filled($value)) {
            return PublicSiteData::whatsappNumber($value);
        }

        return filled($value) ? trim($value) : null;
    }

    public function menu(): View
    {
        return view('admin.utility', [
            'title' => 'Menu Navigasi',
            'kind' => 'menu',
            'menus' => MenuItem::query()->with('children')->whereNull('parent_id')->orderBy('location')->orderBy('sort_order')->get(),
            'menuParents' => MenuItem::query()->whereNull('parent_id')->orderBy('location')->orderBy('sort_order')->get(),
            'menuRoutes' => $this->menuRouteChoices(),
            'menuPages' => Page::query()->published()->where('show_in_menu', true)->orderBy('title')->get(),
        ]);
    }

    public function createMenuItem(Request $request): RedirectResponse
    {
        $menuItem = MenuItem::query()->create($this->validatedMenuItem($request));
        app(AuditTrail::class)->record('create', $menuItem, 'Menambahkan menu '.$menuItem->label, null, $menuItem->getAttributes());

        return back()->with('status', 'Menu berhasil ditambahkan.');
    }

    public function updateMenuItem(Request $request, MenuItem $menuItem): RedirectResponse
    {
        $oldValues = $menuItem->only(['label', 'url', 'route_name', 'target', 'sort_order', 'is_active', 'location', 'parent_id']);
        $menuItem->fill($this->validatedMenuItem($request, $menuItem))->save();
        app(AuditTrail::class)->record('update', $menuItem, 'Memperbarui menu '.$menuItem->label, $oldValues, $menuItem->getAttributes());

        return back()->with('status', 'Menu berhasil diperbarui.');
    }

    public function deleteMenuItem(MenuItem $menuItem): RedirectResponse
    {
        abort_if($menuItem->children()->exists(), 422, 'Hapus submenu terlebih dahulu sebelum menghapus menu utama ini.');
        app(AuditTrail::class)->record('delete', $menuItem, 'Menghapus menu '.$menuItem->label, $menuItem->getAttributes());
        $menuItem->delete();

        return back()->with('status', 'Menu berhasil dihapus.');
    }

    public function restoreDefaultMenu(): RedirectResponse
    {
        DB::transaction(function (): void {
            MenuItem::query()->update(['is_active' => false]);
            app(SiteSettingsSeeder::class)->seedNavigation();
        });
        app(AuditTrail::class)->record('menu_restored', MenuItem::class, 'Mengembalikan menu bawaan website');

        return back()->with('status', 'Menu bawaan dipulihkan. Menu tambahan tetap tersimpan dalam keadaan nonaktif.');
    }

    /** @return array<string, mixed> */
    private function validatedMenuItem(Request $request, ?MenuItem $menuItem = null): array
    {
        $routeChoices = $this->menuRouteChoices();
        $data = $request->validate([
            'label' => ['required', 'string', 'max:255'],
            'location' => ['required', Rule::in(['header', 'footer'])],
            'parent_id' => ['nullable', 'integer', 'exists:menu_items,id'],
            'destination_type' => ['required', Rule::in(['route', 'page', 'url'])],
            'route_name' => ['nullable', 'required_if:destination_type,route', Rule::in(array_keys($routeChoices))],
            'page_id' => ['nullable', 'required_if:destination_type,page', 'integer', Rule::exists('pages', 'id')->where('status', 'published')->where('show_in_menu', true)->whereNull('deleted_at')],
            'url' => ['nullable', 'required_if:destination_type,url', 'string', 'max:2048', static function (string $attribute, mixed $value, \Closure $fail): void {
                if (filled($value) && SafePublicUrl::normalize((string) $value, '') === '') {
                    $fail('Gunakan tautan publik yang diawali /, http://, https://, mailto:, atau tel:.');
                }
            }],
            'target' => ['required', Rule::in(['_self', '_blank'])],
            'sort_order' => ['required', 'integer', 'min:1', 'max:9999'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'label.required' => 'Nama menu wajib diisi.',
            'location.required' => 'Pilih lokasi menu.',
            'route_name.required_if' => 'Pilih halaman tujuan.',
            'page_id.required_if' => 'Pilih halaman statis yang sudah terbit.',
            'url.required_if' => 'Isi alamat tautan menu.',
            'parent_id.exists' => 'Pilih menu utama yang tersedia.',
        ]);

        $parent = isset($data['parent_id']) ? MenuItem::query()->findOrFail($data['parent_id']) : null;
        abort_if($parent && ($parent->parent_id !== null || $parent->location !== $data['location'] || $parent->is($menuItem)), 422, 'Submenu harus berada di bawah menu utama pada lokasi yang sama.');

        $url = match ($data['destination_type']) {
            'route' => null,
            'page' => '/halaman/'.Page::query()->published()->where('show_in_menu', true)->findOrFail($data['page_id'])->slug,
            default => SafePublicUrl::normalize($data['url'], '#'),
        };

        return [
            'label' => $data['label'],
            'location' => $data['location'],
            'parent_id' => $parent?->id,
            'url' => $url,
            'route_name' => $data['destination_type'] === 'route' ? $data['route_name'] : null,
            'target' => $data['target'],
            'sort_order' => $data['sort_order'],
            'is_active' => (bool) ($data['is_active'] ?? false),
        ];
    }

    /** @return array<string, string> */
    private function menuRouteChoices(): array
    {
        return collect([
            'home' => 'Beranda', 'profile.index' => 'Profil desa', 'news.index' => 'Berita',
            'announcements.index' => 'Pengumuman', 'agenda.index' => 'Agenda', 'gallery.index' => 'Galeri',
            'transparency.index' => 'Transparansi', 'budget.index' => 'APBDes', 'documents.index' => 'Dokumen publik',
            'services.index' => 'Informasi layanan', 'potentials.index' => 'Potensi desa', 'statistics' => 'Statistik desa',
            'contact' => 'Kontak', 'privacy' => 'Kebijakan privasi', 'sitemap' => 'Peta situs',
        ])->filter(fn (string $label, string $routeName): bool => Route::has($routeName))->all();
    }

    public function saveMenu(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'sort_order' => ['required', 'array', 'min:1'],
            'sort_order.*' => ['required', 'integer', 'min:1'],
        ]);
        $items = MenuItem::query()->whereIn('id', array_keys($data['sort_order']))->get()->keyBy('id');
        abort_unless($items->count() === count($data['sort_order']), 422, 'Daftar menu berubah. Muat ulang halaman sebelum menyimpan urutan.');

        DB::transaction(function () use ($data, $items): void {
            foreach ($data['sort_order'] as $id => $sortOrder) {
                $items->get((int) $id)->forceFill(['sort_order' => $sortOrder])->save();
            }
        });
        app(AuditTrail::class)->record('menu_updated', MenuItem::class, 'Mengatur urutan menu navigasi');

        return back()->with('status', 'Urutan menu berhasil disimpan.');
    }

    public function media(Request $request): View
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100']], [
            'q.string' => 'Pencarian harus berupa teks.',
            'q.max' => 'Pencarian maksimal 100 karakter.',
        ]);

        $search = trim((string) ($filters['q'] ?? ''));
        $media = Media::query()->with('uploadedBy')->when($search !== '', fn ($query) => $query->where(fn ($subquery) => $subquery->where('original_name', 'like', '%'.$search.'%')->orWhere('alt_text', 'like', '%'.$search.'%')))->latest()->paginate(24)->withQueryString();

        return view('admin.utility', ['title' => 'Pustaka Media', 'kind' => 'media', 'mediaItems' => $media]);
    }

    public function uploadMedia(Request $request): RedirectResponse
    {
        $uploads = array_values(array_filter(
            (array) $request->file('files', []),
            static fn (mixed $file): bool => $file instanceof UploadedFile,
        ));
        abort_unless($uploads !== [], 422, 'Pilih satu atau beberapa berkas yang akan diunggah.');

        $altTexts = (array) $request->input('alt_text', []);
        $allowedExtensions = array_merge(config('desa.media.image_extensions', []), config('desa.media.document_extensions', []));
        $preparedUploads = [];

        foreach ($uploads as $index => $upload) {
            $extension = strtolower($upload->getClientOriginalExtension());
            $mime = strtolower((string) $upload->getMimeType());
            $allowedMimes = config("desa.media.mime_types.{$extension}", []);
            if (! in_array($extension, $allowedExtensions, true) || ! in_array($mime, $allowedMimes, true)) {
                throw ValidationException::withMessages(["files.{$index}" => 'Jenis berkas tidak sesuai dengan berkas yang diizinkan.']);
            }

            if (! $this->hasValidMagicBytes($upload, $extension)) {
                throw ValidationException::withMessages(["files.{$index}" => 'Isi berkas tidak cocok dengan jenis berkas yang dipilih.']);
            }

            $isImage = in_array($extension, config('desa.media.image_extensions', []), true);
            $limit = $isImage ? config('desa.media.max_image_bytes') : config('desa.media.max_document_bytes');
            if ($upload->getSize() > $limit) {
                throw ValidationException::withMessages(["files.{$index}" => $isImage ? 'Ukuran gambar maksimal 5 MB.' : 'Ukuran dokumen maksimal 10 MB.']);
            }

            $image = null;
            if ($isImage) {
                $altText = trim((string) ($altTexts[$index] ?? ''));
                if (blank($altText)) {
                    throw ValidationException::withMessages(["alt_text.{$index}" => 'Teks alternatif wajib diisi untuk setiap gambar.']);
                }
                if (mb_strlen($altText) > 255) {
                    throw ValidationException::withMessages(["alt_text.{$index}" => 'Teks alternatif maksimal 255 karakter.']);
                }

                abort_unless(function_exists('imagecreatefromstring') && function_exists('imagewebp'), 503, 'Pemrosesan gambar belum tersedia di server.');
                $imageInfo = @getimagesize($upload->getRealPath());
                if ($imageInfo === false) {
                    throw ValidationException::withMessages(["files.{$index}" => 'Isi berkas bukan gambar yang valid.']);
                }

                $width = (int) $imageInfo[0];
                $height = (int) $imageInfo[1];
                if ($width > config('desa.media.max_image_side')
                    || $height > config('desa.media.max_image_side')
                    || ($width * $height) > config('desa.media.max_image_pixels')) {
                    throw ValidationException::withMessages(["files.{$index}" => 'Resolusi gambar terlalu besar. Gunakan gambar maksimal 6.000 piksel per sisi dan 8 megapiksel.']);
                }

                $image = @imagecreatefromstring((string) file_get_contents($upload->getRealPath()));
                if (! $image instanceof \GdImage) {
                    throw ValidationException::withMessages(["files.{$index}" => 'Gambar tidak dapat diproses. Unggah ulang berkas tersebut.']);
                }
                $image = $this->correctImageOrientation($image, $upload->getRealPath());
            }

            $preparedUploads[] = [
                'upload' => $upload,
                'extension' => $extension,
                'mime' => $mime,
                'isImage' => $isImage,
                'image' => $image,
                'altText' => trim((string) ($altTexts[$index] ?? '')),
            ];
        }

        foreach ($preparedUploads as $preparedUpload) {
            /** @var UploadedFile $upload */
            $upload = $preparedUpload['upload'];
            /** @var \GdImage|null $image */
            $image = $preparedUpload['image'];
            $originalContents = $image instanceof \GdImage
                ? $this->encodeImage($image, $preparedUpload['extension'])
                : null;
            $media = Media::query()->create([
                'original_name' => Str::limit($upload->getClientOriginalName(), 255, ''),
                'extension' => $preparedUpload['extension'],
                'mime_type' => $preparedUpload['mime'],
                'size_bytes' => $originalContents === null ? $upload->getSize() : strlen($originalContents),
                'width' => $image instanceof \GdImage ? imagesx($image) : null,
                'height' => $image instanceof \GdImage ? imagesy($image) : null,
                'alt_text' => $preparedUpload['altText'] !== '' ? $preparedUpload['altText'] : null,
                'disk' => 'public',
                'uploaded_by' => $request->user()->id,
            ]);

            if ($image instanceof \GdImage) {
                if (! Storage::disk($media->disk)->put($media->path, (string) $originalContents)) {
                    throw ValidationException::withMessages(['files' => 'Berkas gagal disimpan. Coba unggah kembali.']);
                }
                $this->makeImageVariants($media, $image);
                imagedestroy($image);
            } else {
                $upload->storeAs('media', $media->file_name, 'public');
            }

            app(AuditTrail::class)->record('create', $media, 'Mengunggah media: '.$media->original_name);
        }

        return back()->with('status', 'Semua berkas berhasil diunggah.');
    }

    public function deleteMedia(Media $media): RedirectResponse
    {
        abort_unless($media->uploaded_by === auth()->id() || auth()->user()->isSuperAdmin(), 403);
        abort_if($media->isInUse(), 422, 'Berkas masih digunakan. Lepaskan dari konten terlebih dahulu.');
        Storage::disk($media->disk)->delete($media->path);
        foreach ((array) $media->variants as $variant) {
            if (is_string($variant) && ! Str::startsWith($variant, ['http://', 'https://'])) {
                Storage::disk($media->disk)->delete($variant);
            }
        }
        app(AuditTrail::class)->record('delete', $media, 'Menghapus media '.$media->original_name);
        $media->delete();

        return back()->with('status', 'Media berhasil dihapus.');
    }

    public function updateMedia(Request $request, Media $media): RedirectResponse
    {
        abort_unless($media->uploaded_by === $request->user()->id || $request->user()->isSuperAdmin(), 403);

        $isImage = str_starts_with($media->mime_type, 'image/');
        $data = $request->validate([
            'alt_text' => [$isImage ? 'required' : 'nullable', 'string', 'max:255'],
        ], [
            'alt_text.required' => 'Teks alternatif wajib diisi untuk gambar.',
            'alt_text.max' => 'Teks alternatif maksimal 255 karakter.',
        ], ['alt_text' => 'Teks alternatif']);

        $oldValues = ['alt_text' => $media->alt_text];
        $media->forceFill(['alt_text' => $data['alt_text'] ?? null])->save();
        app(AuditTrail::class)->record('update', $media, 'Memperbarui teks alternatif media '.$media->original_name, $oldValues, ['alt_text' => $media->alt_text]);

        return back()->with('status', 'Informasi media berhasil diperbarui.');
    }

    public function messages(): View
    {
        abort_unless(DB::getSchemaBuilder()->hasTable('contact_messages'), 404);

        return view('admin.utility', ['title' => 'Pesan Masuk', 'kind' => 'messages', 'messages' => ContactMessage::query()->latest()->paginate(20)]);
    }

    public function readMessage(ContactMessage $message): RedirectResponse
    {
        $message->forceFill(['is_read' => true, 'read_at' => now(), 'read_by' => auth()->id()])->save();
        app(AuditTrail::class)->record('message_read', $message, 'Membaca pesan dari '.$message->name);

        return back()->with('status', 'Pesan ditandai sudah dibaca.');
    }

    public function users(): View
    {
        return view('admin.utility', ['title' => 'Pengguna Admin', 'kind' => 'users', 'users' => User::query()->with('avatarMedia')->latest()->paginate(20)]);
    }

    public function createUser(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'alpha_dash', 'max:80', Rule::unique('users', 'username')],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'role' => ['required', Rule::in(['super_admin', 'admin_konten'])],
            'password' => ['nullable', 'string', Password::min(10)->mixedCase()->numbers()],
        ], [
            'password.min' => 'Kata sandi minimal 10 karakter.',
            'password.mixed' => 'Kata sandi harus memuat huruf besar dan huruf kecil.',
            'password.numbers' => 'Kata sandi harus memuat angka.',
        ], ['password' => 'Kata sandi']);

        if (filled($data['password'] ?? null)) {
            $normalizedPassword = mb_strtolower((string) $data['password']);
            if (in_array($normalizedPassword, [mb_strtolower($data['username']), mb_strtolower($data['email'])], true)) {
                throw ValidationException::withMessages(['password' => 'Kata sandi tidak boleh sama dengan nama pengguna atau email.']);
            }
        }

        $initialPassword = $data['password'] ?? Str::password(16, symbols: false);
        unset($data['password']);
        $user = User::query()->create($data + ['password_hash' => $initialPassword, 'must_change_password' => false, 'is_active' => true]);
        app(AuditTrail::class)->record('user_created', $user, 'Membuat akun pengguna '.$user->username, null, ['name' => $user->name, 'email' => $user->email, 'role' => $user->role->value]);

        return back()->with('temporary_password', ['username' => $user->username, 'email' => $user->email, 'password' => $initialPassword])->with('status', 'Akun dibuat. Pengguna dapat langsung masuk memakai email dan kata sandi ini.');
    }

    public function toggleUser(User $user): RedirectResponse
    {
        abort_if($user->is(auth()->user()), 422, 'Akun yang sedang digunakan tidak dapat dinonaktifkan.');
        if ($user->is_active && $user->isSuperAdmin()) {
            $activeAdmins = User::query()->where('role', 'super_admin')->where('is_active', true)->count();
            abort_if($activeAdmins <= 1, 422, 'Super Admin aktif terakhir tidak dapat dinonaktifkan.');
        }
        $user->is_active = ! $user->is_active;
        $user->save();
        app(AuditTrail::class)->record('user_status_changed', $user, 'Mengubah status akun '.$user->username, null, ['is_active' => $user->is_active]);

        return back()->with('status', 'Status akun berhasil diperbarui.');
    }

    public function changeUserRole(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is($request->user()), 422, 'Peran akun yang sedang digunakan tidak dapat diubah.');
        $data = $request->validate(['role' => ['required', Rule::in(['super_admin', 'admin_konten'])]]);
        $oldRole = $user->role->value;

        if ($oldRole === 'super_admin' && $user->is_active && $data['role'] !== 'super_admin') {
            $activeSuperAdmins = User::query()->where('role', 'super_admin')->where('is_active', true)->count();
            abort_if($activeSuperAdmins <= 1, 422, 'Super Admin aktif terakhir tidak dapat diturunkan perannya.');
        }

        $user->forceFill(['role' => $data['role']])->save();
        app(AuditTrail::class)->record('user_role_changed', $user, 'Mengubah peran akun '.$user->username, ['role' => $oldRole], ['role' => $user->role->value]);

        return back()->with('status', 'Peran akun berhasil diperbarui.');
    }

    public function unlockUser(User $user): RedirectResponse
    {
        abort_if(! $user->locked_until?->isFuture(), 422, 'Akun ini tidak sedang terkunci.');
        $user->forceFill(['failed_login_count' => 0, 'locked_until' => null])->save();
        app(AuditTrail::class)->record('user_unlocked', $user, 'Membuka kunci akun '.$user->username);

        return back()->with('status', 'Akun berhasil dibuka kuncinya.');
    }

    public function resetUserPassword(User $user): RedirectResponse
    {
        abort_if($user->is(auth()->user()), 422, 'Gunakan halaman Profil Saya untuk mengganti kata sandi sendiri.');
        $newPassword = Str::password(16, symbols: false);
        $user->forceFill([
            'password_hash' => $newPassword,
            'must_change_password' => false,
            'failed_login_count' => 0,
            'locked_until' => null,
        ])->save();
        app(AuditTrail::class)->record('password_reset', $user, 'Membuat kata sandi baru untuk '.$user->username);

        return back()
            ->with('temporary_password', ['username' => $user->username, 'email' => $user->email, 'password' => $newPassword])
            ->with('status', 'Kata sandi baru dibuat. Pengguna dapat langsung masuk memakai kata sandi ini.');
    }

    public function deleteUser(User $user): RedirectResponse
    {
        abort_if($user->is(auth()->user()), 422, 'Akun yang sedang digunakan tidak dapat dihapus.');
        $this->protectLastActiveSuperAdmin($user, 'dihapus');
        $oldValues = $user->only(['name', 'email', 'username', 'role', 'is_active']);
        $user->delete();
        app(AuditTrail::class)->record('user_deleted', $user, 'Menghapus akun '.$user->username, $oldValues);

        return back()->with('status', 'Akun dipindahkan ke Sampah.');
    }

    private function protectLastActiveSuperAdmin(User $user, string $action): void
    {
        if ($user->is_active && $user->isSuperAdmin()) {
            $activeSuperAdmins = User::query()->where('role', 'super_admin')->where('is_active', true)->count();
            abort_if($activeSuperAdmins <= 1, 422, "Super Admin aktif terakhir tidak dapat {$action}.");
        }
    }

    public function audit(Request $request): View
    {
        $filters = $request->validate([
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'action' => ['nullable', 'string', 'max:50'],
            'module' => ['nullable', 'string', 'max:100'],
            'q' => ['nullable', 'string', 'max:100'],
            'from_date' => ['nullable', 'date_format:Y-m-d'],
            'to_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from_date'],
        ], [
            'user_id.exists' => 'Pengguna yang dipilih tidak ditemukan.',
            'from_date.date_format' => 'Tanggal awal harus menggunakan format tahun-bulan-tanggal.',
            'to_date.date_format' => 'Tanggal akhir harus menggunakan format tahun-bulan-tanggal.',
            'to_date.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
        ]);
        $logs = AuditLog::query()->with('user')
            ->when(filled($filters['user_id'] ?? null), fn ($query) => $query->where('user_id', $filters['user_id']))
            ->when(filled($filters['action'] ?? null), fn ($query) => $query->where('action', $filters['action']))
            ->when(filled($filters['module'] ?? null), fn ($query) => $query->where('entity_type', $filters['module']))
            ->when(filled($filters['q'] ?? null), fn ($query) => $query->where('description', 'like', '%'.$filters['q'].'%'))
            ->when(filled($filters['from_date'] ?? null), fn ($query) => $query->whereDate('created_at', '>=', $filters['from_date']))
            ->when(filled($filters['to_date'] ?? null), fn ($query) => $query->whereDate('created_at', '<=', $filters['to_date']))
            ->latest()->paginate(30)->withQueryString();

        return view('admin.utility', [
            'title' => 'Log Aktivitas',
            'kind' => 'audit',
            'logs' => $logs,
            'auditUsers' => User::query()->orderBy('name')->get(['id', 'name']),
            'auditModules' => AuditLog::query()->whereNotNull('entity_type')->distinct()->orderBy('entity_type')->pluck('entity_type'),
        ]);
    }

    public function exportAudit(Request $request): StreamedResponse
    {
        $filters = $request->validate([
            'from_date' => ['required', 'date_format:Y-m-d'],
            'to_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:from_date'],
        ], [
            'from_date.required' => 'Pilih tanggal awal ekspor.',
            'to_date.required' => 'Pilih tanggal akhir ekspor.',
            'to_date.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
        ]);
        $fromDate = Carbon::createFromFormat('Y-m-d', $filters['from_date'])->startOfDay();
        $toDate = Carbon::createFromFormat('Y-m-d', $filters['to_date'])->endOfDay();
        if ($fromDate->diffInDays($toDate) > 90) {
            throw ValidationException::withMessages(['to_date' => 'Rentang ekspor log maksimal 90 hari.']);
        }

        $query = AuditLog::query()->leftJoin('users', 'users.id', '=', 'audit_logs.user_id')
            ->select('audit_logs.*', 'users.name as actor_name')
            ->whereBetween('audit_logs.created_at', [$fromDate, $toDate])
            ->orderBy('audit_logs.id');
        app(AuditTrail::class)->record('audit_exported', AuditLog::class, 'Mengekspor log aktivitas '.$filters['from_date'].' sampai '.$filters['to_date']);

        return response()->streamDownload(function () use ($query): void {
            $stream = fopen('php://output', 'w');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, ['Waktu (WIB)', 'Pengguna', 'Aksi', 'Modul', 'ID item', 'Uraian', 'IP', 'Nilai lama', 'Nilai baru']);
            $query->chunk(250, function ($logs) use ($stream): void {
                foreach ($logs as $log) {
                    fputcsv($stream, [
                        $this->safeCsvCell($log->created_at?->timezone('Asia/Jakarta')->format('Y-m-d H:i:s')),
                        $this->safeCsvCell($log->actor_name ?? 'Admin Desa'),
                        $this->safeCsvCell($log->action),
                        $this->safeCsvCell($log->entity_type),
                        $this->safeCsvCell($log->entity_id),
                        $this->safeCsvCell($log->description),
                        $this->safeCsvCell($log->ip_address),
                        $this->safeCsvCell(json_encode($log->old_values, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: ''),
                        $this->safeCsvCell(json_encode($log->new_values, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: ''),
                    ]);
                }
            });
            fclose($stream);
        }, 'log-aktivitas-'.$filters['from_date'].'-'.$filters['to_date'].'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function guide(): View
    {
        return view('admin.utility', ['title' => 'Panduan Admin', 'kind' => 'guide']);
    }

    private function correctImageOrientation(\GdImage $image, string $source): \GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $orientation = (int) (@exif_read_data($source)['Orientation'] ?? 1);
        if (in_array($orientation, [2, 4, 5, 7], true)) {
            imageflip($image, in_array($orientation, [2, 5, 7], true) ? IMG_FLIP_HORIZONTAL : IMG_FLIP_VERTICAL);
        }

        $rotation = match ($orientation) {
            3 => 180,
            5, 8 => 90,
            6, 7 => -90,
            default => 0,
        };
        if ($rotation !== 0) {
            $rotated = imagerotate($image, $rotation, 0);
            if ($rotated instanceof \GdImage) {
                imagedestroy($image);
                $image = $rotated;
            }
        }

        return $image;
    }

    private function hasValidMagicBytes(UploadedFile $upload, string $extension): bool
    {
        $stream = fopen($upload->getRealPath(), 'rb');
        if ($stream === false) {
            return false;
        }

        try {
            $header = fread($stream, 12) ?: '';
        } finally {
            fclose($stream);
        }

        return match ($extension) {
            'jpg', 'jpeg' => str_starts_with($header, "\xFF\xD8\xFF"),
            'png' => str_starts_with($header, "\x89PNG\r\n\x1A\n"),
            'webp' => substr($header, 0, 4) === 'RIFF' && substr($header, 8, 4) === 'WEBP',
            'pdf' => str_starts_with($header, '%PDF-'),
            'docx', 'xlsx' => str_starts_with($header, "PK\x03\x04"),
            default => false,
        };
    }

    private function safeCsvCell(mixed $value): string
    {
        $stringValue = is_scalar($value) ? (string) $value : '';
        if (preg_match('/^[\x00-\x20]*[=+\-@]/u', $stringValue) === 1) {
            return "'".$stringValue;
        }

        return $stringValue;
    }

    private function encodeImage(\GdImage $image, string $extension): string
    {
        if ($extension === 'png' || $extension === 'webp') {
            imagealphablending($image, false);
            imagesavealpha($image, true);
        }

        ob_start();
        $encoded = match ($extension) {
            'jpg', 'jpeg' => imagejpeg($image, null, 88),
            'png' => imagepng($image, null, 6),
            'webp' => imagewebp($image, null, 86),
            default => false,
        };
        $contents = (string) ob_get_clean();
        if (! $encoded || $contents === '') {
            throw ValidationException::withMessages(['files' => 'Gambar gagal diproses. Coba unggah kembali.']);
        }

        return $contents;
    }

    private function makeImageVariants(Media $media, \GdImage $image): void
    {
        $variants = [];
        foreach (['thumbnail' => 480, 'medium' => 1200] as $name => $maxWidth) {
            $width = imagesx($image);
            $height = imagesy($image);
            $ratio = min(1, $maxWidth / max($width, $height));
            $targetWidth = max(1, (int) round($width * $ratio));
            $targetHeight = max(1, (int) round($height * $ratio));
            $resized = imagecreatetruecolor($targetWidth, $targetHeight);
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
            imagefill($resized, 0, 0, imagecolorallocatealpha($resized, 0, 0, 0, 127));
            imagecopyresampled($resized, $image, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);
            $path = 'media/variants/'.$media->id.'-'.$name.'.webp';
            ob_start();
            imagewebp($resized, null, 82);
            Storage::disk($media->disk)->put($path, (string) ob_get_clean());
            imagedestroy($resized);
            $variants[$name] = $path;
        }
        $webpPath = 'media/variants/'.$media->id.'-original.webp';
        ob_start();
        imagewebp($image, null, 84);
        Storage::disk($media->disk)->put($webpPath, (string) ob_get_clean());
        $variants['webp'] = $webpPath;
        $media->forceFill(['variants' => $variants])->save();
    }
}
