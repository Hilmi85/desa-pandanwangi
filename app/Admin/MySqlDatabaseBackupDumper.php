<?php

namespace App\Admin;

use RuntimeException;
use Symfony\Component\Process\Process;

class MySqlDatabaseBackupDumper implements DatabaseBackupDumper
{
    public function dump(string $destination): void
    {
        $connection = config('database.connections.mysql');
        if (config('database.default') !== 'mysql' || ! is_array($connection)) {
            throw new RuntimeException('Backup database hanya dapat dibuat untuk koneksi MySQL.');
        }

        $binary = (string) config('admin.backup.mysql_dump_binary', 'mysqldump');
        $database = (string) ($connection['database'] ?? '');
        $command = [
            $binary,
            '--single-transaction',
            '--skip-lock-tables',
            '--default-character-set=utf8mb4',
            '--host='.(string) ($connection['host'] ?? '127.0.0.1'),
            '--port='.(string) ($connection['port'] ?? '3306'),
            '--user='.(string) ($connection['username'] ?? ''),
            '--result-file='.$destination,
        ];

        if (filled($connection['unix_socket'] ?? null)) {
            $command[] = '--socket='.(string) $connection['unix_socket'];
        }
        $command[] = '--';
        $command[] = $database;

        $process = new Process($command, base_path(), [
            'MYSQL_PWD' => (string) ($connection['password'] ?? ''),
        ]);
        $process->setTimeout((float) config('admin.backup.timeout_seconds', 300));
        $process->run();

        if (! $process->isSuccessful() || ! is_file($destination) || filesize($destination) === 0) {
            throw new RuntimeException('Proses pencadangan database gagal.');
        }
    }
}
