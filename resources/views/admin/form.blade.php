@extends('admin.layout')
@php
    $editing = isset($item);
@endphp
@section('title', ($editing ? 'Ubah ' : 'Tambah ').$definition['singular'].' | Panel Admin')
@section('content')
<div class="admin-breadcrumb"><a href="{{ route('admin.dashboard') }}">Dashboard</a><span aria-hidden="true">›</span><a href="{{ route('admin.modules.index', $definition['key']) }}">{{ $definition['title'] }}</a><span aria-hidden="true">›</span><span>{{ $editing ? 'Ubah' : 'Tambah' }}</span></div>
<div class="admin-page-heading"><div><p class="eyebrow">{{ $editing ? 'Perbarui informasi' : 'Informasi baru' }}</p><h1>{{ $editing ? 'Ubah ' : 'Tambah ' }}{{ $definition['singular'] }}</h1><p>Isi bagian yang tersedia. Tanda <span aria-label="wajib diisi">*</span> berarti wajib.</p></div><div class="admin-heading-actions">@if($editing && $definition['key'] === 'galeri')<a class="button button--primary" href="{{ route('admin.gallery.manage', $item->id) }}">Kelola foto dan video</a>@endif<a class="button button--secondary" href="{{ route('admin.modules.index', $definition['key']) }}">Kembali ke daftar</a></div></div>
<form class="admin-edit-grid" method="POST" action="{{ $editing ? route('admin.modules.update', [$definition['key'], $item->id]) : route('admin.modules.store', $definition['key']) }}" data-admin-editor data-draft-key="admin-draft-{{ $definition['key'] }}-{{ $item?->id ?? 'new' }}">
    @csrf @if($editing) @method('PUT') @endif
    <div class="admin-form-main admin-card">
        @foreach($definition['fields'] as $field)
            @php
                $name = $field['name'];
                $value = old($name, $item?->getAttribute($name));
                if ($value instanceof \BackedEnum) $value = $value->value;
                if ($value instanceof \UnitEnum) $value = $value->name;
                if (($field['type'] ?? '') === 'datetime-local' && $value instanceof \DateTimeInterface) $value = $value->format('Y-m-d\TH:i');
                $inputId = 'field-'.$name;
            @endphp
            @if(($field['panel'] ?? '') === 'seo')
                @if(!$loop->first)<details class="admin-details"><summary>Pengaturan tampilan di Google</summary>@endif
            @endif
            <div class="admin-field @if(($field['panel'] ?? '') === 'seo') admin-field--seo @endif">
                @if(($field['type'] ?? '') !== 'checkbox')<label id="{{ $inputId }}-label" for="{{ $field['type'] === 'richtext' ? $inputId.'-surface' : $inputId }}">{{ $field['label'] }} @if($field['required'] ?? false)<span aria-hidden="true">*</span>@endif</label>@endif
                @switch($field['type'] ?? 'text')
                    @case('textarea')
                        <textarea id="{{ $inputId }}" name="{{ $name }}" rows="4" @required($field['required'] ?? false)>{{ $value }}</textarea>
                        @break
                    @case('richtext')
                        @php($safeEditorContent = app(\App\RichTextSanitizer::class)->sanitize((string) $value))
                        <div class="admin-richtext" data-richtext>
                            <div class="admin-editor-toolbar" role="toolbar" aria-label="Pemformatan isi">
                                <button type="button" data-editor-command="formatBlock" data-editor-value="H2" aria-label="Judul tingkat dua">H2</button>
                                <button type="button" data-editor-command="formatBlock" data-editor-value="H3" aria-label="Judul tingkat tiga">H3</button>
                                <button type="button" data-editor-command="bold" aria-label="Tebal"><strong>B</strong></button>
                                <button type="button" data-editor-command="italic" aria-label="Miring"><em>I</em></button>
                                <button type="button" data-editor-command="insertUnorderedList" aria-label="Daftar butir">• Daftar</button>
                                <button type="button" data-editor-command="insertOrderedList" aria-label="Daftar bernomor">1. Daftar</button>
                                <button type="button" data-editor-command="formatBlock" data-editor-value="BLOCKQUOTE" aria-label="Kutipan">Kutipan</button>
                                <button type="button" data-editor-link>Tambahkan tautan</button>
                                <button type="button" data-editor-table>Tabel</button>
                                <button type="button" data-editor-youtube>YouTube</button>
                                <button type="button" data-editor-open-media>Gambar dari Pustaka Media</button>
                                <button type="button" data-editor-command="insertHorizontalRule" aria-label="Garis pemisah">Garis</button>
                                <button type="button" data-editor-command="undo" aria-label="Urungkan">Urungkan</button>
                                <button type="button" data-editor-command="redo" aria-label="Ulangi">Ulangi</button>
                                <button type="button" data-editor-clear-format>Hapus format</button>
                                <button type="button" data-editor-fullscreen>Layar penuh</button>
                            </div>
                            <div id="{{ $inputId }}-surface" class="admin-editor-surface" contenteditable="true" role="textbox" aria-multiline="true" aria-labelledby="{{ $inputId }}-label" data-editor-surface @if($field['required'] ?? false) data-editor-required @endif>{!! $safeEditorContent !!}</div>
                            <textarea id="{{ $inputId }}" class="admin-richtext-source" name="{{ $name }}" data-richtext-editor aria-hidden="true" tabindex="-1">{{ $safeEditorContent }}</textarea>
                            <p class="admin-editor-count" data-editor-count aria-live="polite">0 kata · sekitar 0 menit baca</p>
                        </div>
                        @break
                    @case('select')
                    @case('category')
                    @case('media')
                    @case('official')
                        @php($fieldChoices = $choices[$name] ?? [])
                        <select id="{{ $inputId }}" name="{{ $name }}" @required($field['required'] ?? false)>
                            @unless($field['required'] ?? false)<option value="">Pilih bila diperlukan</option>@endunless
                            @foreach($fieldChoices as $choiceValue => $choiceLabel)<option value="{{ $choiceValue }}" @selected((string)$value === (string)$choiceValue)>{{ $choiceLabel }}</option>@endforeach
                        </select>
                        @if($field['type'] === 'media')<p class="admin-help">Berkas belum ada? <a href="{{ route('admin.media.index') }}" target="_blank" rel="noopener noreferrer">Buka Pustaka Media</a>.</p>@endif
                        @break
                    @case('tags')
                        @php($tagChoices = $choices[$name] ?? [])
                        @php($selectedTags = old($name, $item?->tags()->pluck('tags.id')->all() ?? []))
                        <select id="{{ $inputId }}" name="{{ $name }}[]" multiple size="5" aria-describedby="{{ $inputId }}-help">
                            @foreach($tagChoices as $choiceValue => $choiceLabel)<option value="{{ $choiceValue }}" @selected(in_array((string) $choiceValue, array_map('strval', (array) $selectedTags), true))>{{ $choiceLabel }}</option>@endforeach
                        </select>
                        <p class="admin-help" id="{{ $inputId }}-help">Pilih satu atau beberapa tag. Tekan Ctrl (Windows) atau Command (Mac) saat memilih lebih dari satu.</p>
                        @break
                    @case('checkbox')
                        <label class="admin-checkbox" for="{{ $inputId }}"><input id="{{ $inputId }}" type="checkbox" name="{{ $name }}" value="1" @checked((bool)$value)> <span>{{ $field['label'] }}</span></label>
                        @break
                    @case('slug')
                        <input id="{{ $inputId }}" name="{{ $name }}" type="text" value="{{ $value }}" autocomplete="off" data-slug-field>
                        <p class="admin-help">Alamat tautan dibuat dari judul. Anda dapat mengubahnya sebelum menyimpan.</p>
                        @break
                    @default
                        <input id="{{ $inputId }}" name="{{ $name }}" type="{{ in_array($field['type'], ['datetime-local', 'number', 'url', 'email']) ? $field['type'] : 'text' }}" value="{{ $value }}" @required($field['required'] ?? false) @if($name === ($definition['slug'] ?? '')) data-slug-field @endif @if($name === ($definition['title_column'] ?? 'title')) data-title-field @endif @if($field['type'] === 'number') min="0" step="any" @endif>
                @endswitch
                @error($name)<p class="admin-field-error" role="alert">{{ $message }}</p>@enderror
                @if(isset($field['help']))<p class="admin-help">{{ $field['help'] }}</p>@endif
                @if($name === 'whatsapp_template')
                    @php($templatePreview = str_replace('{service_name}', old('name', $item?->name ?? 'Nama layanan'), (string) $value))
                    <p class="admin-whatsapp-preview"><strong>Pratinjau pesan:</strong> <span data-whatsapp-preview>{{ $templatePreview }}</span></p>
                @endif
                @if(($field['panel'] ?? '') === 'seo')<small data-character-count data-for="{{ $inputId }}">{{ mb_strlen((string)$value) }}</small>@endif
            </div>
            @if(($field['panel'] ?? '') === 'seo' && ($loop->last || ($definition['fields'][$loop->index + 1]['panel'] ?? '') !== 'seo'))</details>@endif
        @endforeach
        @if($definition['key'] === 'layanan')
            @php($requirementRows = old('requirements', $serviceRequirements))
            @php($stepRows = old('steps', $serviceSteps))
            <section class="admin-service-repeater" data-service-repeater>
                <div class="admin-section-heading"><div><h2>Persyaratan</h2><p>Tambahkan dokumen atau hal yang perlu disiapkan warga. Seret untuk mengubah urutan.</p></div><button class="button button--secondary button--small" type="button" data-service-repeater-add="requirements">Tambah persyaratan</button></div>
                <div class="admin-repeater-list" data-service-repeater-list="requirements">
                    @foreach($requirementRows as $index => $requirement)
                        <div class="admin-repeater-row" data-service-repeater-item draggable="true">
                            <label>Persyaratan<input type="text" name="requirements[{{ $index }}][requirement]" value="{{ $requirement['requirement'] ?? '' }}" maxlength="255" placeholder="Contoh: Fotokopi kartu keluarga"></label>
                            <label class="admin-checkbox"><input type="checkbox" name="requirements[{{ $index }}][is_required]" value="1" @checked((bool) ($requirement['is_required'] ?? false))> Wajib dibawa</label>
                            <div class="admin-repeater-actions"><button class="button button--ghost button--small" type="button" data-service-repeater-move="up">Naik</button><button class="button button--ghost button--small" type="button" data-service-repeater-move="down">Turun</button><button class="button button--danger button--small" type="button" data-service-repeater-remove>Hapus baris</button></div>
                        </div>
                    @endforeach
                </div>
                <template data-service-repeater-template="requirements"><div class="admin-repeater-row" data-service-repeater-item draggable="true"><label>Persyaratan<input type="text" name="requirements[__INDEX__][requirement]" maxlength="255" placeholder="Contoh: Fotokopi kartu keluarga"></label><label class="admin-checkbox"><input type="checkbox" name="requirements[__INDEX__][is_required]" value="1"> Wajib dibawa</label><div class="admin-repeater-actions"><button class="button button--ghost button--small" type="button" data-service-repeater-move="up">Naik</button><button class="button button--ghost button--small" type="button" data-service-repeater-move="down">Turun</button><button class="button button--danger button--small" type="button" data-service-repeater-remove>Hapus baris</button></div></div></template>
                @error('requirements.*.requirement')<p class="admin-field-error" role="alert">{{ $message }}</p>@enderror
            </section>
            <section class="admin-service-repeater" data-service-repeater>
                <div class="admin-section-heading"><div><h2>Langkah pengurusan</h2><p>Urutan langkah menyesuaikan susunan baris.</p></div><button class="button button--secondary button--small" type="button" data-service-repeater-add="steps">Tambah langkah</button></div>
                <div class="admin-repeater-list" data-service-repeater-list="steps">
                    @foreach($stepRows as $index => $step)
                        <div class="admin-repeater-row admin-repeater-row--step" data-service-repeater-item draggable="true"><span class="admin-repeater-step-number" data-service-step-number>{{ $loop->iteration }}</span>
                            <label>Nama langkah<input type="text" name="steps[{{ $index }}][title]" value="{{ $step['title'] ?? '' }}" maxlength="255" placeholder="Contoh: Datang ke kantor desa"></label>
                            <label>Keterangan<textarea name="steps[{{ $index }}][description]" rows="2" maxlength="2000">{{ $step['description'] ?? '' }}</textarea></label>
                            <div class="admin-repeater-actions"><button class="button button--ghost button--small" type="button" data-service-repeater-move="up">Naik</button><button class="button button--ghost button--small" type="button" data-service-repeater-move="down">Turun</button><button class="button button--danger button--small" type="button" data-service-repeater-remove>Hapus baris</button></div>
                        </div>
                    @endforeach
                </div>
                <template data-service-repeater-template="steps"><div class="admin-repeater-row admin-repeater-row--step" data-service-repeater-item draggable="true"><span class="admin-repeater-step-number" data-service-step-number>1</span><label>Nama langkah<input type="text" name="steps[__INDEX__][title]" maxlength="255" placeholder="Contoh: Datang ke kantor desa"></label><label>Keterangan<textarea name="steps[__INDEX__][description]" rows="2" maxlength="2000"></textarea></label><div class="admin-repeater-actions"><button class="button button--ghost button--small" type="button" data-service-repeater-move="up">Naik</button><button class="button button--ghost button--small" type="button" data-service-repeater-move="down">Turun</button><button class="button button--danger button--small" type="button" data-service-repeater-remove>Hapus baris</button></div></div></template>
                @error('steps.*.title')<p class="admin-field-error" role="alert">{{ $message }}</p>@enderror
            </section>
        @endif
        <div class="admin-save-bar"><span data-draft-saved aria-live="polite">Perubahan tersimpan saat Anda menekan tombol simpan.</span><button class="button button--primary" type="submit" name="intent" value="draft">Simpan sebagai draf</button></div>
    </div>
    <aside class="admin-form-side">
        @if(isset($definition['status']))
            <section class="admin-card"><h2>Penerbitan</h2><p>Status saat ini: <strong>{{ $item?->status?->value ? ['published' => 'Terbit', 'draft' => 'Draf', 'scheduled' => 'Terjadwal', 'archived' => 'Diarsipkan'][$item->status->value] : 'Belum disimpan' }}</strong></p>
                @if(($definition['publication_mode'] ?? null) === 'simple')
                    @php($canPublish = $editing && $item->items()->exists())
                    <p class="admin-help">APBDes hanya dapat diterbitkan setelah memiliki sekurangnya satu rincian.</p>
                    @if(!$canPublish)<p class="admin-notice">Simpan tahun ini, lalu tambahkan rincian melalui tombol Rincian.</p>@endif
                    <button class="button button--primary button--full" type="submit" name="intent" value="publish" @disabled(!$canPublish)>Terbitkan</button>
                @else
                    <p class="admin-help">Tanggal terbit atau jadwal dapat diatur pada bagian konten bila tersedia. Jadwal terbit harus berada di masa depan.</p>
                    <button class="button button--primary button--full" type="submit" name="intent" value="publish">Terbitkan sekarang</button>
                    <button class="button button--secondary button--full" type="submit" name="intent" value="schedule">Jadwalkan terbit</button>
                    @if($editing)<button class="button button--ghost button--full" type="submit" name="intent" value="archive">Arsipkan</button>@endif
                @endif
            </section>
        @endif
        <section class="admin-card"><h2>Petunjuk</h2><p>Periksa kembali judul, isi, tanggal dan gambar sebelum menerbitkan. Perubahan pada data terbit langsung tampil di website.</p></section>
        @if($editing)<section class="admin-card admin-meta"><h2>Informasi perubahan</h2><p>Dibuat {{ $item->created_at?->timezone('Asia/Jakarta')->format('d M Y, H.i') }} WIB</p><p>Terakhir diubah {{ $item->updated_at?->timezone('Asia/Jakarta')->format('d M Y, H.i') }} WIB</p></section>@endif
    </aside>
</form>
@if($editorMedia->isNotEmpty())
    <dialog class="admin-editor-media-dialog" data-editor-media-dialog aria-labelledby="editor-media-title">
        <form method="dialog" class="admin-editor-media-picker">
            <div class="admin-section-heading"><h2 id="editor-media-title">Pilih gambar dari Pustaka Media</h2><button class="button button--ghost" value="cancel">Tutup</button></div>
            <label for="editor-media-choice">Gambar<select id="editor-media-choice" data-editor-media-choice required>@foreach($editorMedia as $media)<option value="{{ $media->url('medium') }}" data-alt="{{ $media->alt_text }}">{{ $media->original_name }}{{ $media->alt_text ? ' — '.$media->alt_text : '' }}</option>@endforeach</select></label>
            <label for="editor-image-alt">Teks alternatif<input id="editor-image-alt" type="text" maxlength="255" data-editor-image-alt required></label>
            <label for="editor-image-caption">Keterangan (opsional)<input id="editor-image-caption" type="text" maxlength="500" data-editor-image-caption></label>
            <button class="button button--primary" type="button" data-editor-insert-media>Sisipkan gambar</button>
        </form>
    </dialog>
@endif
@endsection
