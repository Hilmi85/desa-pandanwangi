<?php

namespace App;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

trait RestrictsForceDeleteToSuperAdmin
{
    protected static function bootRestrictsForceDeleteToSuperAdmin(): void
    {
        static::forceDeleting(static function (Model $model): void {
            $actor = Auth::user();

            if (! $actor instanceof User || ! $actor->isSuperAdmin()) {
                throw new AuthorizationException('Hanya super admin yang boleh menghapus data secara permanen.');
            }
        });
    }
}
