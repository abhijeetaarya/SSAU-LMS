<?php

use CodeIgniter\Router\RouteCollection;

$routes->get('/', function () {
    if (auth()->loggedIn()) {
        return redirect()->to('/dashboard');
    }
    return redirect()->to('auth/login');
});

$routes->get('no-access', 'ErrorsController::noAccess', ['as' => 'no-access']);

// React demo (standalone page — no auth required)
$routes->get('react-demo', 'ReactDemo::index');
$routes->get('api/demo-data', 'ReactDemo::demoData');
$routes->post('csp-report', 'CspReportController::receive');

// Application switcher (Solar / Heatpump)
$routes->get('switch-app/(:segment)', 'AppSwitcherController::switch/$1', ['as' => 'switch-app']);

// Cross-app lead transfer
$routes->post('lead-transfer/solar-to-heatpump', 'LeadTransferController::solarToHeatpump');
$routes->post('lead-transfer/heatpump-to-solar', 'LeadTransferController::heatpumpToSolar');


$routes->group('opensolar-webhooks', ['namespace' => 'App\Controllers\Webhook'], function($routes){
	$routes->post('/', 'OpenSolarWebhook::receive');
	$routes->get('/', 'OpenSolarWebhook::receive');
});




// Add this to Footer, Including all module routes
$modules_path = APPPATH . 'Modules/';
	$modules = scandir($modules_path);

foreach ($modules as $module) {
	if ($module === '.' || $module === '..') {
		continue;
	}

	if (is_dir($modules_path) . '/' . $module) {
		$routes_path = $modules_path . $module . '/Config/Routes.php';
		if (file_exists($routes_path)) {
			require $routes_path;
		} else {
			continue;
		}
	}
}

service('auth')->routes($routes);
