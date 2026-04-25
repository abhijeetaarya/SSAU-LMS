<?php

namespace Tests\Unit\Reporting;

use CodeIgniter\Test\CIUnitTestCase;
use Modules\Reporting\Services\DrillDownService;

class DrillDownServiceTest extends CIUnitTestCase
{
    protected DrillDownService $svc;

    protected function setUp(): void
    {
        parent::setUp();
        $this->svc = new TestableDrillDownService();
    }

    public function testResolveActionUrlSimple(): void
    {
        $url = $this->svc->resolveActionUrl('/leads/view/{lead_id}', ['lead_id' => 42]);
        $this->assertEquals('/leads/view/42', $url);
    }

    public function testResolveActionUrlMultiplePlaceholders(): void
    {
        $url = $this->svc->resolveActionUrl('/leads/{lead_id}/edit?vendor={vendor_id}', [
            'lead_id' => 100,
            'vendor_id' => 5,
        ]);
        $this->assertEquals('/leads/100/edit?vendor=5', $url);
    }

    public function testResolveActionUrlMissingColumn(): void
    {
        $url = $this->svc->resolveActionUrl('/leads/view/{lead_id}', ['other' => 42]);
        $this->assertEquals('/leads/view/', $url);
    }

    public function testResolveActionUrlEncodesValues(): void
    {
        $url = $this->svc->resolveActionUrl('/search?q={query}', ['query' => 'hello world']);
        $this->assertEquals('/search?q=hello+world', $url);
    }

    public function testResolveActionsForRow(): void
    {
        $actions = [
            [
                'action_key'   => 'view',
                'label'        => 'View',
                'url_template' => '/item/{id}',
                'icon'         => 'fas fa-eye',
                'target'       => '_blank',
            ],
        ];

        $resolved = $this->svc->resolveActionsForRow($actions, ['id' => 7]);

        $this->assertCount(1, $resolved);
        $this->assertEquals('/item/7', $resolved[0]['url']);
        $this->assertEquals('View', $resolved[0]['label']);
    }

    public function testBuildDrillDownFilters(): void
    {
        $report = ['source_id' => 1];
        $row = ['vendor_name' => 'ACME', 'status' => 'Open', 'total_leads' => 50];
        $groupByColumns = ['vendor_name', 'status'];

        $filters = $this->svc->buildDrillDownFilters($report, $row, $groupByColumns);

        $this->assertEquals(['vendor_name' => 'ACME', 'status' => 'Open'], $filters);
    }

    public function testBuildDrillDownFiltersSkipsNull(): void
    {
        $filters = $this->svc->buildDrillDownFilters(
            ['source_id' => 1],
            ['a' => 'val', 'b' => null],
            ['a', 'b']
        );

        $this->assertArrayHasKey('a', $filters);
        $this->assertArrayNotHasKey('b', $filters);
    }
}

class TestableDrillDownService extends DrillDownService
{
    public function __construct()
    {
        // No DB dependencies - skip parent constructor's model instantiation
    }
}
