<?php

/**
 * ─── Leads Import (must be before main leads group to avoid (:segment) catch-all) ───
 */
$routes->group('leads/import', ['namespace' => 'Modules\Leads\Controllers', 'filter' => 'adminAcl:perm,leads.import'], function($routes){
    $routes->get('/',          'LeadsImportController::index');
    $routes->post('upload',    'LeadsImportController::upload');
    $routes->post('commit',    'LeadsImportController::commit');
    $routes->get('options',    'LeadsImportController::options');
    $routes->post('validate',  'LeadsImportController::validatePreview');
});

/**
 * ─── Main Leads routes ───
 */
$routes->group('leads', ['namespace' => 'Modules\Leads\Controllers'], function($routes){
    $routes->get('/',                              'LeadsController::index');
    $routes->get('map/(:num)',                     'LeadsController::open_gmap/$1');
    $routes->post('duplicate-leads',               'LeadApi::duplicate_leads');
    $routes->post('copy_to_clipboard',             'LeadApi::copy_to_clipboard');
    $routes->post('lead_form',                     'LeadApi::lead_form');
    $routes->post('lead_form_post',                'LeadApi::lead_form_post');
    $routes->get('options/subsources/(:num)',       'LeadApi::subSources/$1');
    $routes->get('options/agents',                 'LeadApi::agents');
    $routes->post('bulk_leads_close',              'LeadApi::bulk_leads_close');
    $routes->post('bulk_leads_reopen',             'LeadApi::bulk_leads_reopen');
    $routes->post('bulk_leads_assign_form',        'LeadApi::bulk_leads_assign_form');
    $routes->post('bulk_leads_assign_save',        'LeadApi::bulk_leads_assign_save');
    $routes->post('bulk_leads_email_form',         'LeadApi::bulk_leads_email_form');
    $routes->post('bulk_leads_email_send',         'LeadApi::bulk_leads_email_send');
    $routes->post('bulk_leads_sms_form',           'LeadApi::bulk_leads_sms_form');
    $routes->post('bulk_leads_sms_send',           'LeadApi::bulk_leads_sms_send');
    $routes->get('(:num)/timeline',                'LeadApi::activity_timeline/$1');
	
    $routes->get('(:segment)',                     'LeadsController::index/$1');
});

/**
 * ─── Global Quick Search (Ctrl+K modal) ───
 */
$routes->group('leads/global-search', ['namespace' => 'Modules\Leads\Controllers'], function ($routes) {
    $routes->post('/',        'GlobalSearchController::search');
    $routes->get('reasons',   'GlobalSearchController::reasons');
});

/**
 * ─── Lead Advanced Search ───
 */
$routes->group('lead-advanced-search', ['namespace' => 'Modules\Leads\Controllers'], function ($routes) {
    $routes->get('/',                              'LeadAdvancedSearchController::index');
    $routes->post('search',                        'LeadAdvancedSearchController::search');
    $routes->post('save-view',                     'LeadsController::save_view');
    $routes->post('delete-view/(:num)',            'LeadsController::delete_view/$1');
    $routes->get('load-view/(:num)',               'LeadsController::load_view/$1');
    $routes->get('saved-filters',                  'LeadsController::saved_filters');
});

/**
 * ─── Saved Views ───
 */
$routes->group('leads-saved-view', ['namespace' => 'Modules\Leads\Controllers'], function($routes){
    // offcanvas pages
    $routes->get('form',                           'SavedViews::form');
    $routes->get('share_view',                     'SavedViews::share_view');
    $routes->get('manage',                         'SavedViews::manage');
    // api
    $routes->get('columns',                        'SavedViews::columns');
    $routes->get('views_list',                     'SavedViews::views_list');
    $routes->post('datatable',                     'SavedViews::datatable');
    $routes->post('save_view',                     'SavedViews::save_view');
    $routes->post('delete_saved_view',             'SavedViews::delete_saved_view');
    $routes->post('reorder_views',                 'SavedViews::reorder_views');
    $routes->post('share',                         'SavedViews::share_view_post');
    // options for share UI
    $routes->get('options/groups',                 'SavedViews::optionGroups');
    $routes->get('options/users',                  'SavedViews::optionUsers');
    $routes->get('qb-filters',                     'SavedViews::qb_filters');
    $routes->get('menu-items',                     'SavedViews::menu_items');
    $routes->get('status-summary',                 'SavedViews::statusSummary');
    $routes->post('status-summary',                'SavedViews::statusSummary');
    $routes->get('task-groups',                    'SavedViews::taskGroups');
    $routes->get('tasks-for-group',                'SavedViews::tasksForGroup');
    $routes->get('active-installers',              'SavedViews::activeInstallers');
    $routes->get('remarks-preview/(:num)',         'SavedViews::remarksPreview/$1');
});
