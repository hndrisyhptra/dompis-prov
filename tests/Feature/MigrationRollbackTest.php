<?php

namespace Tests\Feature;

use App\Models\MappingOwnergrup;
use App\Models\OwnerGroup;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MigrationRollbackTest extends TestCase
{
    use DatabaseMigrations;

    public function test_business_migrations_rollback_and_reapply_without_removing_existing_user_table(): void
    {
        $this->artisan('migrate:rollback', ['--step' => 27, '--force' => true])->assertSuccessful();
        $this->assertFalse(Schema::hasTable('work_orders'));
        $this->assertFalse(Schema::hasTable('wo_issues'));
        $this->assertFalse(Schema::hasTable('progress_descriptions'));
        $this->assertFalse(Schema::hasTable('progress_status_options'));
        $this->assertFalse(Schema::hasTable('indihome_work_orders'));
        $this->assertFalse(Schema::hasTable('indihome_sync_runs'));
        $this->assertTrue(Schema::hasTable('users'));
        $this->assertFalse(Schema::hasColumn('users', 'role'));
        $this->artisan('migrate', ['--force' => true])->assertSuccessful();
        $this->assertTrue(Schema::hasTable('work_orders'));
        $this->assertTrue(Schema::hasTable('wo_issues'));
        $this->assertTrue(Schema::hasTable('progress_descriptions'));
        $this->assertTrue(Schema::hasTable('progress_status_options'));
        $this->assertTrue(Schema::hasTable('indihome_work_orders'));
        $this->assertTrue(Schema::hasTable('indihome_sync_runs'));
        $this->assertTrue(Schema::hasColumn('work_orders', 'progress_status_label'));
        $this->assertTrue(Schema::hasColumn('users', 'active'));
    }

    public function test_new_owner_group_master_preserves_existing_mapping_rows(): void
    {
        $this->artisan('migrate:rollback', ['--step' => 4, '--force' => true])->assertSuccessful();
        $legacy = MappingOwnergrup::create([
            'owner_grup' => 'Legacy Owner Uji', 'kelompok_ownergrup' => 'LEGACY CUSTOM', 'active' => false,
        ]);
        $before = $legacy->fresh()->getRawOriginal();

        $this->artisan('migrate', ['--force' => true])->assertSuccessful();

        $this->assertContains('DISTRICT', OwnerGroup::names());
        $this->assertContains('LEGACY CUSTOM', OwnerGroup::names());
        $this->assertSame($before, $legacy->fresh()->getRawOriginal());
    }
}
