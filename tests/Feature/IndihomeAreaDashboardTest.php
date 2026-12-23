<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\IndihomeSyncRun;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class IndihomeAreaDashboardTest extends OloTestCase
{
    public function test_checkpoint_counts_and_fixed_targets_match_on_public_and_area_dashboards(): void
    {
        $this->travelTo(Carbon::parse('2026-12-22 17:05:00', 'UTC'));
        IndihomeSyncRun::create([
            'trigger' => 'manual', 'state' => 'success', 'finished_at' => Carbon::parse('2026-12-22 16:58:00', 'UTC'),
        ]);
        $magelang = Branch::create(['code' => 'MGL-HI', 'name' => 'Magelang']);
        $madiun = Branch::create(['code' => 'MAD-HI', 'name' => 'Madiun']);
        $today = '2026-12-23';
        $yesterday = '2026-12-22';
        $tomorrow = '2026-12-24';

        $orders = [
            [$magelang, 'Startwork', $yesterday, $yesterday],
            [$magelang, 'Contwork', $today, $today],
            [$magelang, 'STARTWORK', $tomorrow, $tomorrow],
            [$magelang, 'CANCLWORK', $today, $today],
            [$magelang, 'WORKFAIL', $today, $today],
            [$magelang, 'INSTCOMP', $yesterday, $today],
            [$magelang, 'VALCOM', $today, $today],
            [$magelang, 'ACTCOMP', $yesterday, $yesterday],
            [$magelang, 'COMPWORK', $today, $today],
            [$magelang, 'COMPWORK', $yesterday, $today],
            [$magelang, 'COMPWORK', $yesterday, $yesterday],
            [$madiun, 'STARTWORK', $yesterday, $yesterday],
            [$madiun, 'VALSTART', $today, $today],
            [$this->branch, 'COMPWORK', $today, $today],
        ];

        foreach ($orders as $index => [$branch, $status, $created, $statusDay]) {
            DB::table('indihome_work_orders')->insert([
                'wonum' => 'PRIVATE-CHECKPOINT-'.$index, 'id_branches' => $branch->getKey(),
                'scorderno' => $index === 8 ? '00001234' : null,
                'status' => $status, 'datecreated' => $created.' 0:01:00', 'statusdate' => $statusDay.' 0:02:00',
                'source_hash' => hash('sha256', (string) $index), 'customer_name' => 'Nama privat fixture',
            ]);
        }

        $filters = ['dashboard_service' => 'indihome'];
        $this->get(route('public.dashboard'))->assertOk()->assertViewIs('area.indihome-dashboard')
            ->assertSeeInOrder(['>INDIHOME</a>', '>WIBS</a>'], false)
            ->assertSee(route('public.dashboard', ['dashboard_service' => 'wibs']));
        $this->get(route('public.dashboard', ['dashboard_service' => 'wibs']))->assertOk()->assertViewIs('area.dashboard');
        $this->get(route('public.dashboard', ['tab' => 'owner-group']))->assertOk()->assertViewIs('area.dashboard');
        $public = $this->get(route('public.dashboard', $filters))->assertOk()
            ->assertViewIs('area.indihome-dashboard')->assertSeeText('PS One Day Service')
            ->assertSee('aria-label="PS/RE HI · Area 3 Jawa Bali · 67%"', false)
            ->assertSee('aria-label="PS/RE HI · MAGELANG · 100%"', false)->assertSeeText('1.719')
            ->assertSeeText('Source: Kpro - Fullfilment End State')->assertSeeText('Last Sync : 22/12/2026 23:58 WIB')
            ->assertDontSee('PRIVATE-CHECKPOINT-');

        $this->assertSame(['target' => 1719, 're' => 3, 'acomp' => 3, 'ps' => 2, 'one_day' => 1], $public->viewData('area'));
        $regions = $public->viewData('regions');
        $this->assertSame(['target' => 56, 're' => 2, 'acomp' => 2, 'ps' => 2, 'one_day' => 1], $regions['JATENG-DIY']['branches']['MAGELANG']);
        $this->assertSame([564, 801, 354], array_map(fn ($group) => $group['total']['target'], array_values($regions)));

        $orderFilters = ['report_date' => $today, 'region' => 'JATENG-DIY', 'branch' => 'MAGELANG'];
        foreach (['re' => 2, 'acomp' => 2, 'ps' => 2, 'est' => 4, 'one_day' => 1, 'ratio' => 4] as $metric => $count) {
            $this->get(route('public.indihome-orders', $orderFilters + ['metric' => $metric, 'modal' => 1]))
                ->assertOk()->assertHeader('X-Dashboard-Fragment', 'orders')->assertSeeText('SC Order No')->assertSee('PRIVATE-CHECKPOINT-')
                ->assertDontSee('Nama privat fixture')->assertViewHas('orders', fn ($orders) => $orders->total() === $count);
        }
        $this->get(route('public.indihome-orders', $orderFilters + ['metric' => 'one_day']))
            ->assertOk()->assertViewIs('area.indihome-orders')->assertSee('PRIVATE-CHECKPOINT-8')->assertSeeText('00001234')
            ->assertDontSee('PRIVATE-CHECKPOINT-9');
        $this->get(route('public.dashboard', $filters + ['report_date' => $yesterday]))->assertOk()
            ->assertViewHas('area', ['target' => 1719, 're' => 2, 'acomp' => 1, 'ps' => 1, 'one_day' => 1]);
        $this->actingAs($this->area)->get(route('public.dashboard', $filters))
            ->assertRedirect(route('area.dashboard', $filters));
        $this->get(route('area.dashboard'))->assertOk()->assertViewIs('area.indihome-dashboard')
            ->assertSeeInOrder(['>INDIHOME</a>', '>WIBS</a>'], false);
        $this->get(route('area.dashboard', ['dashboard_service' => 'wibs']))->assertOk()->assertViewIs('area.dashboard');
        $this->get(route('area.dashboard', $filters))->assertOk()->assertViewIs('area.indihome-dashboard')
            ->assertViewHas('regions', $regions)->assertViewHas('area', $public->viewData('area'));
        $this->get(route('area.indihome-orders', $orderFilters + ['metric' => 'one_day', 'modal' => 1]))
            ->assertOk()->assertSee('PRIVATE-CHECKPOINT-8')->assertSeeText('00001234');
        $this->actingAs($this->user())->get(route('area.dashboard', $filters))->assertForbidden();
        $this->get(route('area.indihome-orders', $orderFilters + ['metric' => 'ps']))->assertForbidden();
    }
}
