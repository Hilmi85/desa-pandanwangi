<?php

namespace App\Console\Commands;

use App\Admin\AdminBackupService;
use Illuminate\Console\Command;
use RuntimeException;

class CreateBackupNow extends Command
{
    protected $signature = 'backup:create';

    protected $description = 'Membuat backup database dan berkas unggahan';

    public function handle(AdminBackupService $backupService): int
    {
        try {
            $backupService->create();
        } catch (RuntimeException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->info('Backup berhasil dibuat.');

        return self::SUCCESS;
    }
}
