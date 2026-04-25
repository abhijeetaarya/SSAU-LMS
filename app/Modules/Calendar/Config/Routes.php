<?php

$routes->group('calendar', ['namespace' => 'Modules\Calendar\Controllers'], function ($routes) {
    $routes->get('/', 'CalendarController::index');
    $routes->post('appt_list', 'CalendarController::appt_list');
});

$routes->group('installation-calendar', ['namespace' => 'Modules\Calendar\Controllers', 'filter' => 'adminAcl:perm,leads.installation_calendar'], function ($routes) {
    $routes->get('/', 					'InstallationCalendar::index');
    $routes->post('events', 			'InstallationCalendar::events');
    $routes->post('event-detail', 		'InstallationCalendar::eventDetail');
    $routes->post('save-remark', 		'InstallationCalendar::saveRemark');
});
