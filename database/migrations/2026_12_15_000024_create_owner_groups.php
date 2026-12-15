<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('owner_groups')) {
            $mappingColumn = collect(Schema::getColumns('mapping_ownergrup'))->firstWhere('name', 'kelompok_ownergrup');
            Schema::create('owner_groups', function (Blueprint $table) use ($mappingColumn) {
                $table->bigIncrements('id_owner_groups');
                $name = $table->string('name', 80)->unique();
                if (DB::getDriverName() === 'mysql' && ! empty($mappingColumn['collation'])) {
                    $name->charset(strstr($mappingColumn['collation'], '_', true))->collation($mappingColumn['collation']);
                }
                $table->timestamps();
            });
        }

        $defaults = ['DISTRICT', 'PMD', 'ED REGIONAL', 'SDI REGIONAL', 'FF SO 3', 'FF SO 4', 'DCS', 'CSO', 'MSO'];
        $names = array_unique([...$defaults, ...DB::table('mapping_ownergrup')->distinct()->pluck('kelompok_ownergrup')->all()]);
        $now = now();
        foreach (array_chunk($names, 100) as $chunk) {
            DB::table('owner_groups')->insertOrIgnore(array_map(fn ($name) => [
                'name' => $name, 'created_at' => $now, 'updated_at' => $now,
            ], $chunk));
        }

        if (! collect(Schema::getForeignKeys('mapping_ownergrup'))->contains('foreign_table', 'owner_groups')) {
            Schema::table('mapping_ownergrup', function (Blueprint $table) {
                $table->foreign('kelompok_ownergrup', 'mapping_ownergrup_group_fk')->references('name')
                    ->on('owner_groups')->cascadeOnUpdate()->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::table('mapping_ownergrup', function (Blueprint $table) {
            $table->dropForeign(DB::getDriverName() === 'sqlite' ? ['kelompok_ownergrup'] : 'mapping_ownergrup_group_fk');
        });
        Schema::dropIfExists('owner_groups');
    }
};
