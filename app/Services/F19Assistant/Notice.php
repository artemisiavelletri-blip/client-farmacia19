<?php
namespace App\Services\F19Assistant;

use Illuminate\Http\Request;

final class Notice
{
    public const VERSION = '2026-12-24-v2';
    public const SESSION_KEY = 'f19_assistant_notice';

    public static function accepted(Request $request): bool
    {
        $user = $request->user();
        $record = $request->session()->get(self::SESSION_KEY);
        return $user !== null && is_array($record)
            && ($record['version'] ?? null) === self::VERSION
            && ($record['account'] ?? null) === (string) $user->getAuthIdentifier();
    }

    /** The caller must enforce the existing pilot access and validate the explicit request to start. */
    public static function start(Request $request): void
    {
        $request->session()->forget('f19_assistant_filters');
        $request->session()->put(self::SESSION_KEY, [
            'version' => self::VERSION,
            'account' => (string) $request->user()->getAuthIdentifier(),
        ]);
    }

    public static function end(Request $request): void
    {
        $request->session()->forget([self::SESSION_KEY, 'f19_assistant_filters']);
    }
}
