<?php

namespace App\Models;

use Closure;
use Illuminate\Database\Eloquent\Model;

class OwnerGroup extends Model
{
    protected $primaryKey = 'id_owner_groups';

    protected $fillable = ['name'];

    public static function names(): array
    {
        return static::orderBy('id_owner_groups')->pluck('name')->all();
    }

    public static function validateFilter(string $attribute, string $name, Closure $fail): void
    {
        if ($name !== 'unmapped' && ! in_array($name, static::where('name', $name)->pluck('name')->all(), true)) {
            $fail('Pilih kelompok Owner Grup yang tersedia.');
        }
    }

    public function mappings()
    {
        return $this->hasMany(MappingOwnergrup::class, 'kelompok_ownergrup', 'name');
    }
}
