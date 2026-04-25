<?php

$routes->group('pylon', ["namespace" => "\Modules\Pylon\Controllers", 'filter' => 'adminAcl:perm,sidebar.pylon'], static function ($routes) {
    $routes->get('/', 								'PylonController::index');
    $routes->post('list', 							'PylonController::list');
    $routes->get('view/(:segment)', 				'PylonController::view/$1');
    $routes->post('sync-project', 					'PylonController::syncProject');
    $routes->post('sync-project-by-id/(:segment)', 	'PylonController::syncProjectById/$1');
	$routes->post('sync-all', 						'PylonController::syncAll');
	$routes->get('import-page', 					'PylonController::importPage');
    $routes->post('push', 							'PylonPushController::pushLead');
});
