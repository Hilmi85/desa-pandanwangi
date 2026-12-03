<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Banner;
use App\Models\BudgetYear;
use App\Models\DailyVisit;
use App\Models\Document;
use App\Models\Event;
use App\Models\Media;
use App\Models\PageVisit;
use App\Models\Post;
use App\Models\Potential;
use App\Models\SiteSetting;
use App\Models\VillageOfficial;
use App\Models\VillageProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $today = today();
        $since = now()->subDays(29)->startOfDay();
        $posts = Post::query();
        $settings = SiteSetting::query()->pluck('value', 'key');
        $profile = VillageProfile::query()->where('singleton_key', 'main')->first();
        $systemWidgets = null;
        if ($request->user()->isSuperAdmin()) {
            $lastBackup = DB::table('backups_log')->latest()->first();
            $backupStatus = match ($lastBackup?->status) {
                'succeeded' => 'Berhasil',
                'running' => 'Sedang diproses',
                'failed' => 'Gagal',
                default => null,
            };
            $systemWidgets = [
                'Backup terakhir' => $lastBackup === null ? 'Belum ada' : Carbon::parse($lastBackup->created_at)->timezone(config('app.timezone'))->format('d/m/Y H.i').' WIB · '.$backupStatus,
                'Penyimpanan media' => number_format(Media::query()->sum('size_bytes') / 1048576, 1, ',', '.').' MB',
                'Versi aplikasi' => config('app.version', 'Belum ditetapkan'),
                'Login gagal 24 jam terakhir' => AuditLog::query()->where('action', 'login_failed')->where('created_at', '>=', now()->subDay())->count(),
            ];
        }
        $checklist = collect([
            'Unggah logo desa' => filled($settings->get('logo_media_id')),
            'Isi alamat atau nomor kontak desa' => filled($settings->get('address')) || filled($settings->get('phone')) || filled($settings->get('whatsapp')),
            'Tulis sambutan di halaman beranda' => filled($settings->get('welcome_text')),
            'Lengkapi sejarah, visi, dan misi desa' => filled($profile?->history) && filled($profile?->vision) && filled($profile?->mission),
            'Tambahkan sedikitnya satu banner aktif' => Banner::query()->where('is_active', true)->exists(),
            'Isi struktur perangkat desa' => VillageOfficial::query()->where('is_active', true)->exists(),
        ]);

        return view('admin.dashboard', [
            'greeting' => match (true) {
                now()->hour < 11 => 'Selamat pagi',
                now()->hour < 15 => 'Selamat siang',
                now()->hour < 19 => 'Selamat sore',
                default => 'Selamat malam',
            },
            'summary' => [
                'Berita terbit' => (clone $posts)->where('type', 'news')->where('status', 'published')->count(),
                'Draf' => (clone $posts)->where('status', 'draft')->count(),
                'Terjadwal' => (clone $posts)->where('status', 'scheduled')->count(),
                'Agenda mendatang' => Event::query()->where('status', 'published')->where('start_at', '>=', now())->count(),
                'Dokumen' => Document::query()->count(),
                'Potensi desa' => Potential::query()->count(),
                'Pesan belum dibaca' => DB::table('contact_messages')->where('is_read', false)->count(),
            ],
            'visits' => DailyVisit::query()->whereDate('date', '>=', $since)->orderBy('date')->get(),
            'todayVisits' => DailyVisit::query()->whereDate('date', $today)->value('visits_count') ?? 0,
            'weekVisits' => DailyVisit::query()->whereDate('date', '>=', now()->subDays(6)->toDateString())->sum('visits_count'),
            'monthVisits' => DailyVisit::query()->whereDate('date', '>=', $since)->sum('visits_count'),
            'popularPages' => PageVisit::query()
                ->select('path', 'content_type', DB::raw('SUM(visits_count) as visits_count'))
                ->whereDate('date', '>=', $since)
                ->groupBy('path', 'content_type')
                ->orderByDesc('visits_count')
                ->limit(5)
                ->get(),
            'activities' => AuditLog::query()->with('user')->when(! $request->user()->isSuperAdmin(), fn ($query) => $query->where('user_id', $request->user()->id))->latest()->limit(10)->get(),
            'freshness' => [
                'Belum ada berita baru dalam 30 hari.' => ! Post::query()->where('type', 'news')->where('created_at', '>=', now()->subDays(30))->exists(),
                'Belum ada agenda mendatang.' => ! Event::query()->where('status', 'published')->where('start_at', '>=', now())->exists(),
                'Data APBDes tahun ini belum tersedia.' => ! BudgetYear::query()->where('year', $today->year)->exists(),
                'Ada pengumuman penting yang sudah kedaluwarsa.' => Post::query()->where('type', 'announcement')->where('is_pinned', true)->where('expired_at', '<', now())->exists(),
            ],
            'checklist' => $checklist,
            'systemWidgets' => $systemWidgets,
        ]);
    }
}
