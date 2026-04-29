<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

final class AuditLogger
{
    public static function log(string $action, ?Model $auditable = null, array $meta = []): void
    {
        $user = Auth::user();
        $request = request();

        AuditLog::query()->create([
            'user_id' => $user instanceof User ? $user->id : null,
            'action' => $action,
            'auditable_type' => $auditable !== null ? $auditable->getMorphClass() : null,
            'auditable_id' => $auditable?->getKey(),
            'meta' => $meta !== [] ? $meta : null,
            'ip_address' => self::clientIp($request),
            'user_agent' => $request instanceof Request ? substr((string) $request->userAgent(), 0, 2000) : null,
        ]);
    }

    private static function clientIp(?Request $request): ?string
    {
        if ($request === null) {
            return null;
        }

        return $request->ip();
    }
}
