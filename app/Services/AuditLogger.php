<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;

class AuditLogger
{
    /**
     * Catat tindakan penting beserta pelaku, entitas, ID transaksi/pesanan, dan waktu.
     * Jangan pernah memasukkan kata sandi atau kredensial ke $payloadSummary.
     */
    public static function log(
        ?User $actor,
        string $action,
        string $entityType,
        string $entityId,
        array $payloadSummary = []
    ): AuditLog {
        // Saring kunci sensitif sebagai pengaman tambahan
        unset($payloadSummary['password'], $payloadSummary['password_confirmation'], $payloadSummary['token']);

        // Kolom entity_id berukuran 64 karakter, sedangkan path rute dapat lebih panjang.
        if (mb_strlen($entityId) > 64) {
            $entityId = mb_substr($entityId, 0, 35).'…'.mb_substr($entityId, -28);
        }

        return AuditLog::create([
            'actor_id' => $actor?->id,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'payload_summary' => $payloadSummary ?: null,
            'created_at' => now(),
        ]);
    }
}
