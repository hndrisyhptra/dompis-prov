<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('progress_descriptions')) {
            Schema::create('progress_descriptions', function (Blueprint $table) {
                $table->bigIncrements('id_progress_descriptions');
                $table->string('name', 160)->unique();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('progress_descriptions');
    }
};
