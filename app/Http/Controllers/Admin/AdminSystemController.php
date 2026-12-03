<?php

namespace App\Http\Controllers\Admin;

use App\Admin\AdminBackupService;
use App\Admin\AuditTrail;
use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Models\SiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AdminSystemController extends Controller
{
    public function index(): View
    {
        $latestBackup = DB::table('backups_log')->latest()->first();

        return view('admin.utility', [
            'title' => 'Backup & Pemeliharaan',
            'kind' => 'system',
            'storageBytes' => Media::query()->sum('size_bytes'),
            'maintenanceMode' => SiteSetting::query()->where('group', 'appearance')->where('key', 'maintenance_mode')->value('value') === 'true',
            'latestBackup' => $latestBackup,
            'backupIsStale' => $latestBackup === null || Carbon::parse($latestBackup->created_at)->lt(now()->subDays(7)),
            'backups' => DB::table('backups_log')
                ->leftJoin('users', 'users.id', '=', 'backups_log.created_by')
                ->select('backups_log.*', 'users.name as creator_name')
                ->latest('backups_log.created_at')
                ->paginate(10),
        ]);
    }

    public function create(AdminBackupService $backupService): RedirectResponse
    {
        try {
            $backupService->create();
        } catch (RuntimeException $exception) {
            return back()->withErrors(['backup' => $exception->getMessage()]);
        }

        return back()->with('status', 'Backup database dan berkas unggahan berhasil dibuat.');
    }

    public function download(int $backup): BinaryFileResponse
    {
        $record = DB::table('backups_log')->where('id', $backup)->first();
        abort_unless($record !== null && $record->status === 'succeeded' && filled($record->file_name), 404);
        abort_unless(basename($record->file_name) === $record->file_name, 404);

        $path = Storage::disk('local')->path('backups/'.$record->file_name);
        abort_unless(is_file($path), 404);
        app(AuditTrail::class)->record('backup_downloaded', 'Backup', 'Mengunduh backup '.$record->file_name, null, ['file_name' => $record->file_name]);

        return response()->download($path, $record->file_name, ['Content-Type' => 'application/zip']);
    }

    public function toggleMaintenanceMode(): RedirectResponse
    {
        $setting = SiteSetting::query()->where('group', 'appearance')->where('key', 'maintenance_mode')->firstOrFail();
        $oldValue = $setting->value;
        $setting->value = $oldValue === 'true' ? 'false' : 'true';
        $setting->save();

        app(AuditTrail::class)->record(
            'maintenance_mode_changed',
            $setting,
            $setting->value === 'true' ? 'Mengaktifkan mode pemeliharaan website' : 'Menonaktifkan mode pemeliharaan website',
            ['maintenance_mode' => $oldValue],
            ['maintenance_mode' => $setting->value],
        );

        return back()->with('status', $setting->value === 'true'
            ? 'Mode pemeliharaan aktif. Website publik menampilkan pemberitahuan perbaikan.'
            : 'Mode pemeliharaan dinonaktifkan. Website kembali dapat dibuka.');
    }

    public function clearCache(): RedirectResponse
    {
        Artisan::call('optimize:clear');
        app(AuditTrail::class)->record('cache_cleared', 'System', 'Membersihkan cache aplikasi');

        return back()->with('status', 'Cache aplikasi berhasil dibersihkan.');
    }
}
