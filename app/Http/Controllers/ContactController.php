<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\PublicSiteData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContactController extends BasePublicController
{
    public function index(): View
    {
        $settings = app(PublicSiteData::class)->layoutData()['settings'];
        $hours = is_array($settings['service_hours'] ?? null) ? $settings['service_hours'] : [];
        $days = ['senin' => 'Senin', 'selasa' => 'Selasa', 'rabu' => 'Rabu', 'kamis' => 'Kamis', 'jumat' => 'Jumat', 'sabtu' => 'Sabtu', 'minggu' => 'Minggu'];
        $today = $days[strtolower(now()->locale('id')->translatedFormat('l'))] ?? 'Senin';
        $todayHours = $this->serviceHoursForDay($hours, strtolower($today));
        $embedUrl = $this->safeEmbedUrl($settings['map_embed_url'] ?? null);

        return view('public.contact.index', [
            'title' => 'Kontak dan Lokasi',
            'metaTitle' => 'Kontak dan Lokasi | '.($settings['village_name'] ?? 'Desa Pandanwangi'),
            'metaDescription' => 'Alamat, kanal kontak, jam pelayanan, dan lokasi kantor desa.',
            'settings' => $settings,
            'hours' => $hours,
            'days' => $days,
            'today' => $today,
            'todayHours' => $todayHours,
            'isOpen' => $this->isOfficeOpen($todayHours),
            'isOfficeOpen' => $this->isOfficeOpen($todayHours),
            'mapEmbedUrl' => $embedUrl,
            'breadcrumbs' => [['label' => 'Kontak dan Lokasi']],
        ]);
    }

    public function submit(Request $request): RedirectResponse
    {
        if (filled($request->input('website_url'))) {
            return back()->with('contact_status', 'Terima kasih. Pesan Anda sudah kami terima dan akan ditindaklanjuti petugas desa.');
        }

        $request->merge([
            'name' => trim((string) $request->input('name')),
            'contact' => trim((string) $request->input('contact')),
            'message' => trim((string) $request->input('message')),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'contact' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
            'privacy' => ['accepted'],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'name.max' => 'Nama maksimal 100 karakter.',
            'contact.required' => 'Email atau nomor telepon wajib diisi.',
            'contact.max' => 'Email atau nomor telepon maksimal 150 karakter.',
            'message.required' => 'Pesan wajib diisi.',
            'message.min' => 'Pesan minimal 10 karakter.',
            'message.max' => 'Pesan maksimal 2000 karakter.',
            'privacy.accepted' => 'Anda perlu menyetujui kebijakan privasi.',
        ], [
            'name' => 'Nama',
            'contact' => 'Email atau nomor telepon',
            'message' => 'Pesan',
            'privacy' => 'Persetujuan kebijakan privasi',
        ]);

        ContactMessage::query()->create([
            'name' => $validated['name'],
            'contact' => $validated['contact'],
            'message' => $validated['message'],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('contact_status', 'Terima kasih. Pesan Anda sudah kami terima dan akan ditindaklanjuti petugas desa.');
    }
}
