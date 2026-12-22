<?php

namespace App\Models;

use App\Support\IndihomeColumns;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class IndihomeWorkOrder extends Model
{
    protected $hidden = IndihomeColumns::PRIVATE_FIELDS;

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if (! $user->active || ! $user->role->progress()) {
            return $query->whereRaw('1 = 0');
        }

        return $user->role->areaScope() ? $query : $query->whereIn('id_branches',
            $user->branches()->where('branches.active', true)->select('branches.id_branches'));
    }

    public function assignedBranch()
    {
        return $this->belongsTo(Branch::class, 'id_branches')->withTrashed();
    }
}
