<?php

namespace App\Admin;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use Throwable;
use ZipArchive;

class AdminBackupService
{
    public function __construct(private DatabaseBackupDumper $databaseDumper) {}

    public function create(): int
    {
        $filename = 'backup-'.now()->format('Ymd-His').'-'.Str::lower(Str::random(8)).'.zip';
        $backupPath = Storage::disk('local')->path('backups/'.$filename);
        $workDirectory = Storage::disk('local')->path('backups/.work-'.Str::uuid());
        $databasePath = $workDirectory.DIRECTORY_SEPARATOR.'database.sql';
        File::ensureDirectoryExists($workDirectory);
        File::ensureDirectoryExists(dirname($backupPath));

        $backupId = DB::table('backups_log')->insertGetId([
            'created_by' => auth()->id(),
            'status' => 'running',
            'file_name' => $filename,
            'size_bytes' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        try {
            $this->databaseDumper->dump($databasePath);
            $this->archive($databasePath, $backupPath);
            $sizeBytes = filesize($backupPath);
            if ($sizeBytes === false || $sizeBytes === 0) {
                throw new RuntimeException('Arsip backup kosong.');
            }

            DB::table('backups_log')->where('id', $backupId)->update([
                'status' => 'succeeded',
                'size_bytes' => $sizeBytes,
                'updated_at' => now(),
            ]);
            app(AuditTrail::class)->record('backup_created', 'Backup', 'Membuat backup database dan berkas unggahan', null, [
                'file_name' => $filename,
                'size_bytes' => $sizeBytes,
            ]);

            return $backupId;
        } catch (Throwable $exception) {
            File::delete($backupPath);
            DB::table('backups_log')->where('id', $backupId)->update([
                'status' => 'failed',
                'error_message' => 'Backup gagal. Periksa konfigurasi database dan ruang penyimpanan.',
                'updated_at' => now(),
            ]);
            Log::error('Admin backup failed.', ['backup_id' => $backupId, 'exception' => $exception::class]);
            app(AuditTrail::class)->record('backup_failed', 'Backup', 'Pembuatan backup gagal');

            throw new RuntimeException('Backup gagal dibuat. Periksa konfigurasi dan coba lagi.');
        } finally {
            File::deleteDirectory($workDirectory);
        }
    }

    private function archive(string $databasePath, string $backupPath): void
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi ZIP tidak tersedia.');
        }

        $archive = new ZipArchive;
        if ($archive->open($backupPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Arsip backup tidak dapat dibuat.');
        }

        if (! $archive->addFile($databasePath, 'database.sql')) {
            $archive->close();

            throw new RuntimeException('Dump database tidak dapat ditambahkan ke arsip.');
        }
        $this->addUploads($archive);
        if (! $archive->close()) {
            throw new RuntimeException('Arsip backup tidak dapat disimpan.');
        }
    }

    private function addUploads(ZipArchive $archive): void
    {
        $uploadRoot = Storage::disk('public')->path('');
        if (! is_dir($uploadRoot)) {
            return;
        }

        $root = realpath($uploadRoot);
        if ($root === false) {
            return;
        }

        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::LEAVES_ONLY,
        );

        foreach ($files as $file) {
            if (! $file->isFile() || $file->isLink()) {
                continue;
            }

            $relativePath = ltrim(str_replace('\\', '/', substr($file->getPathname(), strlen($root))), '/');
            if (! $archive->addFile($file->getPathname(), 'uploads/'.$relativePath)) {
                throw new RuntimeException('Berkas unggahan tidak dapat ditambahkan ke arsip.');
            }
        }
    }
}
