<?php

namespace App\Admin;

interface DatabaseBackupDumper
{
    public function dump(string $destination): void;
}
