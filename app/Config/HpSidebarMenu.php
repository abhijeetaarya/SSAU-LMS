<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Heatpump Sidebar Menu Configuration
 *
 * Loaded instead of SidebarMenu when active_app = 'heatpump'.
 * Same item format as SidebarMenu — see that file for docs.
 *
 * All HP permissions use 3-segment naming: heatpump.{module}.{action}
 * Shield wildcard heatpump.* matches all of them (first-segment match).
 */
class HpSidebarMenu extends BaseConfig
{
    public array $items = [
        [
            'label'  => 'Dashboard',
            'icon'   => 'fas fa-fire',
            'url'    => 'hp/dashboard',
            'perm'   => 'heatpump.dashboard.view',
            'active' => 'hp/dashboard',
        ],
        [
            'label'    => 'Calendar',
            'icon'     => 'far fa-calendar-alt',
            'url'      => '#',
            'perm'     => 'heatpump.calendar.view',
            'active'   => 'hp/calendar',
            'children' => [
                [
                    'label'  => 'Installation Calendar',
                    'url'    => 'hp/calendar',
                    'perm'   => 'heatpump.calendar.view',
                    'active' => 'hp/calendar',
                ],
            ],
        ],
        [
            'label'    => 'Leads',
            'icon'     => 'far fa-address-book',
            'url'      => '#',
            'perm'     => 'heatpump.leads.view',
            'active'   => 'hp/leads',
            'children' => [
                [
                    'label'  => 'Leads',
                    'url'    => 'hp/leads',
                    'perm'   => 'heatpump.leads.view',
                    'active' => 'hp/leads',
                ],
                [
                    'label'  => 'Sale Leads',
                    'url'    => 'hp/leads/sales',
                    'perm'   => 'heatpump.salesform.view',
                    'active' => 'hp/leads',
                ],
                [
                    'label'  => 'Rebate Leads',
                    'url'    => 'hp/rebate-leads',
                    'perm'   => 'heatpump.leads.view',
                    'active' => 'hp/rebate-leads',
                ],
            ],
        ],
        [
            'label'  => 'Attention',
            'icon'   => 'fas fa-bullhorn',
            'url'    => 'hp/attention',
            'perm'   => 'heatpump.leads.view',
            'active' => 'hp/attention',
        ],
        [
            'label'  => 'Invoices',
            'icon'   => 'fas fa-file-invoice-dollar',
            'url'    => 'hp/invoice',
            'perm'   => 'heatpump.invoice.view',
            'active' => 'hp/invoice',
        ],
        [
            'label'    => 'Reports',
            'icon'     => 'fas fa-chart-bar',
            'url'      => '#',
            'perm'     => 'heatpump.report.view',
            'active'   => 'hp/report',
            'children' => [
                [
                    'label'  => 'Sales Rep Report',
                    'url'    => 'hp/report/sales-rep',
                    'perm'   => 'heatpump.report.view',
                    'active' => 'hp/report',
                ],
                [
                    'label'  => 'Vendor Report',
                    'url'    => 'hp/report/vendor',
                    'perm'   => 'heatpump.report.view',
                    'active' => 'hp/report',
                ],
                [
                    'label'  => 'Lead Assigned Report',
                    'url'    => 'hp/report/lead-assigned',
                    'perm'   => 'heatpump.report.view',
                    'active' => 'hp/report',
                ],
                [
                    'label'  => 'Invoice Report',
                    'url'    => 'hp/report/invoices',
                    'perm'   => 'heatpump.report.view',
                    'active' => 'hp/report',
                ],
            ],
        ],
        [
            'label'  => 'HP Users',
            'icon'   => 'fas fa-users-cog',
            'url'    => 'hp/users',
            'perm'   => 'heatpump.users.manage',
            'active' => 'hp/users',
        ],
        [
            'label'  => 'Settings',
            'icon'   => 'fas fa-sliders-h',
            'url'    => 'hp/master',
            'perm'   => 'heatpump.master.manage',
            'active' => 'hp/master',
        ],
    ];
}
