<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IndihomeSyncRun extends Model
{
    protected $fillable = ['id_users', 'trigger', 'state', 'stats', 'error', 'finished_at'];

    protected function casts(): array
    {
        return ['stats' => 'array', 'finished_at' => 'datetime'];
    }

    public function progressStatus(): array
    {
        $finished = in_array($this->state, ['success', 'partial'], true);
        $active = in_array($this->state, ['queued', 'running'], true);
        $stats = $this->stats ?? [];
        $accepted = ($stats['new'] ?? 0) + ($stats['updated'] ?? 0) + ($stats['unchanged'] ?? 0);
        $read = $stats['read'] ?? 0;
        $phase = match ($this->state) {
            'queued' => 'Menunggu worker antrean',
            'running' => $stats['phase'] ?? 'Memulai sinkronisasi',
            'success' => 'Sinkronisasi selesai',
            'partial' => 'Sinkronisasi selesai dengan pengecualian',
            default => 'Sinkronisasi gagal',
        };

        return [
            'active' => $active, 'progress' => $finished ? 100 : ($stats['progress'] ?? 0), 'phase' => $phase,
            'accepted' => $finished ? $accepted : null, 'read' => $finished ? $read : null,
            'success_rate' => $finished && $read > 0 ? round(100 * $accepted / $read, 1) : null,
            'error' => $this->error,
        ];
    }
}
