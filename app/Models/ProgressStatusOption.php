<?php

namespace App\Models;

use App\Support\WorkOrderActions;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class ProgressStatusOption extends Model
{
    protected $primaryKey = 'id_progress_status_options';

    protected $fillable = ['name', 'base_category'];

    public function snapshotLabel(): ?string
    {
        $default = WorkOrderActions::MODES['progress']['categories'][$this->base_category] ?? null;

        return $this->preset_key === $this->base_category && $this->name === $default ? null : $this->name;
    }

    public static function choices(): Collection
    {
        return self::orderBy('id_progress_status_options')->get()->keyBy(
            fn (self $option) => $option->preset_key ?? 'status:'.$option->getKey()
        );
    }
}
