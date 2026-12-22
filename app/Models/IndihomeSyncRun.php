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
}
