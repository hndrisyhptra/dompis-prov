<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\WorkOrder;
use DOMDocument;
use DOMXPath;

class AreaOpenProductsTest extends OloTestCase
{
    public function test_area_mapping_tab_matches_open_product_drilldowns_with_and_without_login(): void
    {
        $this->branch->update(['region_id' => 1]);
        $otherBranch = Branch::create(['code' => 'PRODUCT-OTHER', 'name' => 'Branch Product Lain', 'region_id' => 2]);
        $this->order('METRO-OPEN', $this->branch->getKey(), 'METRO');
        $this->order('METRO-SPACES', $this->branch->getKey(), ' METRO ');
        $this->order('METRO-STUCK', $this->branch->getKey(), 'METRO', 'STUCK');
        $this->order('INTERNET-OPEN', $this->branch->getKey(), 'INTERNET');
        $this->order('MISSING-PRODUCT', $this->branch->getKey(), null);
        $this->order('BLANK-PRODUCT', $this->branch->getKey(), ' ');
        $this->order('OTHER-OPEN', $otherBranch->getKey(), 'METRO');
        $this->order('UNASSIGNED-OPEN', null, '0');

        $filters = ['tab' => 'mapping-order', 'jenis_pekerjaan' => 'NEW INSTALL', 'month' => '2026-09'];
        $public = $this->get(route('public.dashboard', $filters))->assertOk();
        $this->actingAs($this->area);
        $private = $this->get(route('area.dashboard', $filters))->assertOk();
        $report = $private->viewData('openProducts');
        $this->assertSame($report, $public->viewData('openProducts'));
        $this->assertSame(7, $report['total']);
        $this->assertSame(8, $private->viewData('summary')['total']);
        $this->assertSame(5, $report['regions'][1]['total']);
        $this->assertSame(3, $report['totals']['service:METRO']);
        $this->assertSame(2, $report['regions'][1]['counts']['service:METRO']);
        $this->assertSame(1, $report['regions']['without_region']['total']);

        foreach ([$private, $public] as $page) {
            $page->assertSee('Mapping Order OPEN per Product Name / Layanan')->assertSee('Belum ditugaskan')
                ->assertSee('Layanan belum terisi')->assertDontSee('Mapping Jenis Pekerjaan');
        }
        $this->post('/logout')->assertRedirect();

        foreach ([$public, $private] as $page) {
            if ($page === $private) {
                $this->actingAs($this->area);
            }
            $dom = new DOMDocument;
            @$dom->loadHTML('<?xml encoding="UTF-8">'.$page->getContent());
            $xpath = new DOMXPath($dom);
            $this->assertSame(['Progress', 'Owner Group', 'Ach PS', 'Mapping Order', 'OPEN & STUCK'], array_map(
                fn ($node) => trim($node->textContent),
                iterator_to_array($xpath->query('//nav[@aria-label="Tab dashboard Area"]/a')),
            ));
            $this->assertSame(3, $xpath->query('//table[contains(@class, "open-product-table")]/tbody[@hidden]')->length);
            $this->assertSame(3, $xpath->query('//table[contains(@class, "open-product-table")]//button[@data-region-toggle]')->length);
            $this->assertSame(['Region / Branch', '0', 'INTERNET', 'METRO', 'Layanan belum terisi', 'Grand Total'], array_map(
                fn ($cell) => trim($cell->textContent),
                iterator_to_array($xpath->query('//table[contains(@class, "open-product-table")]/thead/tr/th')),
            ));
            $this->assertSame(['1', '1', '3', '2', '7'], array_map(
                fn ($cell) => trim($cell->textContent),
                iterator_to_array($xpath->query('//table[contains(@class, "open-product-table")]/tfoot/tr/td')),
            ));
            foreach ($xpath->query('//table[contains(@class, "open-product-table")]//a[@data-dashboard-orders]') as $link) {
                $url = $link->getAttribute('href');
                parse_str(parse_url($url, PHP_URL_QUERY), $query);
                $this->assertSame('OPEN', $query['mapping_order']);
                $modal = $this->get($url.'&modal=1')->assertOk()->assertHeader('X-Dashboard-Fragment', 'orders');
                $this->assertSame((int) trim($link->textContent), $modal->viewData('orders')->total(), $url);
                $modal->assertDontSee('METRO-STUCK');
            }
        }

        $filtered = $this->get(route('area.dashboard', $filters + ['branch' => $this->branch->getKey(), 'service' => 'METRO']))->assertOk();
        $this->assertSame(2, $filtered->viewData('openProducts')['total']);
        $this->assertSame(['service:METRO'], array_keys($filtered->viewData('openProducts')['columns']));
        $this->get(route('area.dashboard', $filters + ['service' => 'Kosong']))->assertOk()->assertSee('Belum ada order OPEN dalam filter ini');
    }

    private function order(string $id, ?int $branch, ?string $product, string $mapping = 'OPEN'): void
    {
        $order = WorkOrder::create([
            'source_system' => 'BIMA', 'no_tq_sc_id' => $id, 'id_branches' => $branch,
            'layanan' => $product, 'jenis_pekerjaan' => 'NEW INSTALL',
            'source_bima_fields' => [], 'source_snapshot_hash' => hash('sha256', $id),
        ]);
        WorkOrder::whereKey($order->getKey())->update(['mapping_order' => $mapping]);
    }
}
