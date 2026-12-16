<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('work_orders', 'progress_status_label')) {
            Schema::table('work_orders', fn (Blueprint $table) => $table->string('progress_status_label', 160)->nullable());
        }
        foreach (['old_progress_status_label', 'new_progress_status_label'] as $column) {
            if (! Schema::hasColumn('wo_status_events', $column)) {
                Schema::table('wo_status_events', fn (Blueprint $table) => $table->string($column, 160)->nullable());
            }
        }
        if (! Schema::hasTable('progress_status_options')) {
            Schema::create('progress_status_options', function (Blueprint $table) {
                $table->bigIncrements('id_progress_status_options');
                $table->string('name', 160)->unique();
                $table->string('base_category', 40);
                $table->string('preset_key', 40)->nullable()->unique();
                $table->timestamps();
            });
        }
        $now = now();
        foreach (['OGP BIMA' => 'OGP BIMA', 'RESUBMIT AO' => 'Resubmit AO', 'SURVEY' => 'SURVEY', 'JT' => 'JT',
            'INSTALASI' => 'INSTALASI', 'CANCEL' => 'Cancel Order', 'HOLD' => 'HOLD', 'BUTUH QE' => 'Butuh QE', 'PERIZINAN' => 'Perizinan'] as $key => $name) {
            DB::table('progress_status_options')->insertOrIgnore([
                'preset_key' => $key, 'base_category' => $key, 'name' => $name, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('progress_status_options');
        Schema::table('wo_status_events', fn (Blueprint $table) => $table->dropColumn(['old_progress_status_label', 'new_progress_status_label']));
        Schema::table('work_orders', fn (Blueprint $table) => $table->dropColumn('progress_status_label'));
    }
};
