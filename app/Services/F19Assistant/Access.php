<?php
namespace App\Services\F19Assistant;

use Illuminate\Contracts\Auth\Authenticatable;

final class Access
{
    /** Durante il collaudo, nessun accesso anonimo o da altri account. */
    public static function allows(?Authenticatable $user): bool
    {
        return $user !== null && (string) $user->getAuthIdentifier() === '35';
    }
}
