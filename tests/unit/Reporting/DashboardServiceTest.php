<?php

namespace Tests\Unit\Reporting;

use CodeIgniter\Test\CIUnitTestCase;
use Modules\Reporting\Services\DashboardService;

class DashboardServiceTest extends CIUnitTestCase
{
    public function testCanAccessDashboardOwner(): void
    {
        $svc = new TestableDashboardService();
        $dashboard = ['created_by' => 5, 'is_shared' => 0, 'allowed_groups' => '[]'];
        $ctx = ['user_id' => 5, 'group_name' => 'user'];

        $this->assertTrue($svc->canAccessDashboard($dashboard, $ctx));
    }

    public function testCanAccessDashboardDeniedNonOwnerPrivate(): void
    {
        $svc = new TestableDashboardService();
        $dashboard = ['created_by' => 5, 'is_shared' => 0, 'allowed_groups' => '[]'];
        $ctx = ['user_id' => 10, 'group_name' => 'user'];

        $this->assertFalse($svc->canAccessDashboard($dashboard, $ctx));
    }

    public function testCanAccessSharedDashboardNoGroupFilter(): void
    {
        $svc = new TestableDashboardService();
        $dashboard = ['created_by' => 5, 'is_shared' => 1, 'allowed_groups' => '[]'];
        $ctx = ['user_id' => 10, 'group_name' => 'user'];

        $this->assertTrue($svc->canAccessDashboard($dashboard, $ctx));
    }

    public function testCanAccessSharedDashboardMatchingGroup(): void
    {
        $svc = new TestableDashboardService();
        $dashboard = ['created_by' => 5, 'is_shared' => 1, 'allowed_groups' => '["admin","manager"]'];
        $ctx = ['user_id' => 10, 'group_name' => 'admin'];

        $this->assertTrue($svc->canAccessDashboard($dashboard, $ctx));
    }

    public function testCanAccessSharedDashboardNonMatchingGroup(): void
    {
        $svc = new TestableDashboardService();
        $dashboard = ['created_by' => 5, 'is_shared' => 1, 'allowed_groups' => '["admin","manager"]'];
        $ctx = ['user_id' => 10, 'group_name' => 'user'];

        $this->assertFalse($svc->canAccessDashboard($dashboard, $ctx));
    }

    public function testCanAccessSharedNullGroups(): void
    {
        $svc = new TestableDashboardService();
        $dashboard = ['created_by' => 5, 'is_shared' => 1, 'allowed_groups' => null];
        $ctx = ['user_id' => 10, 'group_name' => 'user'];

        $this->assertTrue($svc->canAccessDashboard($dashboard, $ctx));
    }
}

class TestableDashboardService extends DashboardService
{
    public function __construct()
    {
        // No DB dependencies
    }
}
