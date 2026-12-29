<?php
namespace App\Services\F19Assistant;

use Illuminate\Contracts\Auth\Authenticatable;

final class Access
{
    /** Older deployments without the migration retain the original restricted pilot. */
    public static function allows(?Authenticatable $user, ?object $settings = null): bool
    {
        if ($settings === null) {
            try { $settings = Settings::get(); }
            catch (\Throwable) { return false; }
        }
        if (!$settings || !(bool)($settings->enabled ?? false)) return false;
        $mode = $settings->access_mode ?? 'test';
        return match ($mode) {
            'test' => $user !== null && in_array((string)$user->getAuthIdentifier(),
                preg_split('/[\s,]+/', trim((string)($settings->test_user_ids ?? '35')), -1, PREG_SPLIT_NO_EMPTY) ?: [], true),
            'authenticated' => $user !== null,
            'public' => true,
            default => false,
        };
    }
}
