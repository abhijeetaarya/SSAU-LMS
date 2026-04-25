<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

$routes->group('reminders', ['namespace' => 'Modules\Reminders\Controllers'], function ($routes) {
    $routes->get('/',               'ReminderController::index');
    $routes->post('store',          'ReminderController::store');
    $routes->post('update/(:num)',  'ReminderController::update/$1');
    $routes->post('action',         'ReminderController::action');         // complete, dismiss, delete, snooze
    $routes->get('due',             'ReminderController::dueNow');         // poll: reminders firing now
    $routes->get('today',           'ReminderController::today');          // today's list
    $routes->get('count',           'ReminderController::count');          // badge count
    $routes->get('calendar-data',   'ReminderController::calendarData');   // for calendar integration
    $routes->get('search-lead',     'ReminderController::searchLead');     // lead search
});
