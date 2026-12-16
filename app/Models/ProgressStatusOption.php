<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class ProgressStatusOption extends Model
{
    protected $primaryKey = 'id_progress_status_options';

    protected $fillable = ['name', 'base_category'];

    public static function choices(): Collection
    {
        return self::orderBy('id_progress_status_options')->get()->keyBy(
            fn (self $option) => $option->preset_key ?? 'status:'.$option->getKey()
        );
    }
}
