<?php

use App\Support\IndihomeColumns;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('indihome_work_orders', function (Blueprint $table) {
            $table->id();
            $wonum = $table->string('wonum', 191)->unique();
            if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
                $wonum->charset('utf8mb4')->collation('utf8mb4_bin');
            }
            $table->foreignId('id_branches')->nullable()->constrained('branches', 'id_branches')->nullOnDelete();
            foreach (IndihomeColumns::HEADERS as $header) {
                if ($header !== 'WONUM') {
                    $table->text(IndihomeColumns::name($header))->nullable();
                }
            }
            $table->char('source_hash', 64);
            $table->timestamps();
        });

        Schema::create('indihome_sync_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_users')->nullable()->constrained('users', 'id_users')->nullOnDelete();
            $table->string('trigger', 12);
            $table->string('state', 16)->index();
            $table->json('stats')->nullable();
            $table->string('error')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('indihome_sync_runs');
        Schema::dropIfExists('indihome_work_orders');
    }
};
