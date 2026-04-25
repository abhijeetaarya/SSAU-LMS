<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

$routes->group('api/v1', [
    'namespace' => 'Modules\Api\Controllers',
    'filter'    => 'tokenAuth',
], function ($routes) {

    // Lead sources
    $routes->get('lead-sources', 'LeadApiController::sources');

    // Leads
    $routes->post('leads',       'LeadApiController::create');
    $routes->post('leads/fb',    'LeadApiController::createFbLead');

    // Vendors & Agents
    $routes->get('vendors',      'UserApiController::vendors');
    $routes->get('agents',       'UserApiController::agents');
});
