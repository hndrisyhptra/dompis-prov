<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class ProgressDescription extends Model
{
    protected $primaryKey = 'id_progress_descriptions';

    protected $fillable = ['name'];

    public static function available(): bool
    {
        return Schema::hasTable('progress_descriptions');
    }
}
