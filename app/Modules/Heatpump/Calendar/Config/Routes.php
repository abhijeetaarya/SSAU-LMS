<?php

$routes->group('hp/calendar', [
    'namespace' => 'Modules\Heatpump\Calendar\Controllers',
    'filter'    => 'adminAcl:perm,heatpump.calendar.view',
], function ($routes) {
    $routes->get('/',           'HpCalendarController::index');
    $routes->post('events',     'HpCalendarController::events');
    $routes->post('lead-info',  'HpCalendarController::leadInfo');
});
