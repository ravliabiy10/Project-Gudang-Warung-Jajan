<?php

namespace App\Services;

use App\Models\AuditLog;

class AuditLogger
{
    public function catat(
        string $aksi,
        string $entitas,
        int|string|null $entitasId,
        ?string $deskripsi = null,
        ?array $dataLama = null,
        ?array $dataBaru = null,
    ): AuditLog {
        return AuditLog::create([
            'user_id' => auth()->id(),
            'aksi' => $aksi,
            'entitas' => $entitas,
            'entitas_id' => $entitasId === null ? null : (string) $entitasId,
            'deskripsi' => $deskripsi,
            'data_lama' => $dataLama,
            'data_baru' => $dataBaru,
            'ip' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }
}
