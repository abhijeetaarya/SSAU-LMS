<?php

$routes->group('ajax-request', ['namespace' => 'Modules\AjaxRequest\Controllers'], function($routes){
    $routes->get('case_status_list',	'AjaxRequest::getCaseStatus');
    $routes->get('salesreps',			'AjaxRequest::salesreps');
});