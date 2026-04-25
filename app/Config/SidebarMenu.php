<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Sidebar Menu Configuration
 *
 * Defines all left-sidebar menu items. Visibility is controlled by the `perm`
 * key — superadmin/manager can grant or revoke these permissions per role
 * through the existing ACL UI (master/acl/permissions).
 *
 * Item format:
 *   label    – display text
 *   icon     – FontAwesome class
 *   url      – relative URL (passed to base_url())
 *   perm     – permission code (null = visible to all logged-in users)
 *   active   – string|array of URI segment(s) that mark this item as active
 *   children – optional array of sub-items (same format, no further nesting)
 */
class SidebarMenu extends BaseConfig
{
    public array $items = [
        [
            'label'  => 'Dashboard',
            'icon'   => 'fas fa-home',
            'url'    => 'dashboard',
            'perm'   => null,
            'active' => 'dashboard',
        ],
        [
            'label'    => 'Calendar',
            'icon'     => 'far fa-calendar-alt',
            'url'      => '#',
            'perm'     => 'sidebar.calendar',
            'active'   => 'calendar',
            'children' => [
                [
                    'label'  => 'My Calendar',
                    'url'    => 'calendar',
                    'perm'   => 'leads.appt_calendar',
                    'active' => 'calendar',
                ],
                [
                    'label'  => 'Installation Calendar',
                    'url'    => 'installation-calendar',
                    'perm'   => 'leads.installation_calendar',
                    'active' => 'installation-calendar',
                ],
            ],
        ],
        [
            'label'    => 'Leads',
            'icon'     => 'far fa-address-book',
            'url'      => '#',
            'perm'     => 'sidebar.leads',
            'active'   => 'leads',
            'children' => [
                [
                    'label'  => 'Leads',
                    'url'    => 'leads',
                    'perm'   => 'sidebar.leads.all',
                    'active' => 'leads',
                ],
                [
                    'label'  => 'Sale Leads',
                    'url'    => 'leads/sales',
                    'perm'   => 'leads.sale_leads_access',
                    'active' => 'leads',
                ],
                [
                    'label'  => 'Rebate Leads',
                    'url'    => 'rebate-leads',
                    'perm'   => 'leads.rebate_leads_access',
                    'active' => 'rebate-leads',
                ],
                [
                    'label'  => 'BOI Leads',
                    'url'    => 'boi-leads',
                    'perm'   => 'sidebar.leads.boi',
                    'active' => 'boi-leads',
                ],
            ],
        ],
        [
            'label'  => 'Final Closer',
            'icon'   => 'fas fa-gavel',
            'url'    => 'closer-review',
            'perm'   => 'sidebar.final_closer',
            'active' => 'closer-review',
        ],
        [
            'label'  => 'Attention',
            'icon'   => 'fas fa-bullhorn',
            'url'    => 'attention',
            'perm'   => 'sidebar.attention',
            'active' => 'attention',
        ],
        [
            'label'  => 'Complaints',
            'icon'   => 'fas fa-headset',
            'url'    => 'complaint',
            'perm'   => 'sidebar.complaints',
            'active' => 'complaint',
        ],
        [
            'label'  => 'Invoices',
            'icon'   => 'fas fa-file-invoice-dollar',
            'url'    => 'invoice',
            'perm'   => 'sidebar.invoices',
            'active' => 'invoice',
        ],
        [
            'label'    => 'STC',
            'icon'     => 'fas fa-sun',
            'url'      => '#',
            'perm'     => 'sidebar.stc',
            'active'   => 'stc',
            'children' => [
                [
                    'label'  => 'Panel STC',
                    'url'    => 'stc/panel',
                    'perm'   => null,
                    'active' => 'stc',
                ],
                [
                    'label'  => 'Battery STC',
                    'url'    => 'stc/battery',
                    'perm'   => null,
                    'active' => 'stc',
                ],
            ],
        ],
        [
            'label'  => 'Inventory',
            'icon'   => 'fas fa-boxes',
            'url'    => 'inventory',
            'perm'   => 'sidebar.inventory',
            'active' => 'inventory',
        ],
        [
            'label'  => 'Reports',
            'icon'   => 'fas fa-chart-bar',
            'url'    => 'reports',
            'perm'   => 'sidebar.reports',
            'active' => 'reports',
        ],
        [
            'label'  => 'Product Docs',
            'icon'   => 'far fa-folder-open',
            'url'    => 'product-documents',
            'perm'   => 'utility.product_document_access',
            'active' => 'product-documents',
        ],
        [
            'label'  => 'Useful Docs',
            'icon'   => 'far fa-bookmark',
            'url'    => 'documents-library',
            'perm'   => 'utility.usefull_document_access',
            'active' => 'documents-library',
        ],
        [
            'label'  => 'My Agents',
            'icon'   => 'fas fa-user-friends',
            'url'    => 'users',
            'perm'   => null,
            'group'  => 'vendor',
            'active' => 'users',
        ],
        [
            'label'    => 'Pylon',
            'icon'     => 'fas fa-solar-panel',
            'url'      => '#',
            'perm'     => 'sidebar.pylon',
            'active'   => 'pylon',
            'children' => [
                [
                    'label'  => 'Projects',
                    'url'    => 'pylon',
                    'perm'   => null,
                    'active' => 'pylon',
                ],
                [
                    'label'  => 'Import Projects',
                    'url'    => 'pylon/import-page',
                    'perm'   => null,
                    'active' => 'pylon/import-page',
                ],
            ],
        ],
        [
            'label'  => 'Settings',
            'icon'   => 'fas fa-sliders-h',
            'url'    => 'master',
            'perm'   => 'master.access',
            'active' => ['master', 'vendors', 'users', 'acl', 'app-setting'],
        ],
    ];
}
