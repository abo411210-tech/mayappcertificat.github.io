<?php

namespace App\Services;

use App\Models\JournalAudit;
use Illuminate\Database\Eloquent\Model;

class AuditService
{
    public static function log(string $action, ?Model $cible = null, array $details = []): void
    {
        $request = request();

        JournalAudit::create([
            'user_id' => $request->user()?->id,
            'action' => $action,
            'cible_type' => $cible ? class_basename($cible) : null,
            'cible_id' => $cible?->getKey(),
            'adresse_ip' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
            'details' => $details ?: null,
        ]);
    }
}
