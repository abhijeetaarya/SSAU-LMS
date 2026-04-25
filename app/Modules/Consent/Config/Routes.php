<?php

// ============================
// Customer Consent
// ============================
$routes->group('customer-consent', ['namespace' => 'Modules\\Consent\\Controllers'], function($routes){
	$routes->get('(:segment)', 			'CustomerConsent::view/$1');
	$routes->post('(:segment)/submit', 	'CustomerConsent::submit/$1');
	$routes->post('(:segment)/sign', 	'CustomerConsent::sign/$1');
	$routes->get('(:segment)/pdf', 		'CustomerConsent::pdf/$1');
	$routes->get('(:segment)/signed', 	'CustomerConsent::signed/$1');
	$routes->post('(:segment)/revoke', 	'CustomerConsent::revoke/$1');
	$routes->get('(:segment)/revoked', 	'CustomerConsent::revoked/$1');

});

// ============================
// Consent Master
// ============================
$routes->group('consent-master', ['namespace' => 'Modules\\Consent\\Controllers\\Master', 'filter' => 'adminAcl:perm,master.consent.view'], function($routes){
	// Forms
	$routes->get('forms', 'ConsentFormsController::index');
	$routes->get('forms/(:num)/edit-content', 'ConsentFormsController::editContent/$1');

	// Offcanvas CRUD
	$routes->post('consent_form', 'ConsentFormsController::consent_form');
	$routes->post('consent_form_post', 'ConsentFormsController::consent_form_post');
	$routes->post('forms/(:num)/publish', 'ConsentFormsController::publish/$1');

	// Versions
	$routes->get('forms/(:num)/versions/(:num)/edit', 		'ConsentVersionsController::edit/$1/$2');
	$routes->post('forms/(:num)/versions/(:num)/save', 		'ConsentVersionsController::save/$1/$2');
	$routes->post('forms/(:num)/versions/(:num)/publish', 	'ConsentVersionsController::publish/$1/$2');
	$routes->get('forms/(:num)/versions/(:num)/preview', 	'ConsentVersionsController::preview/$1/$2');
	$routes->get('forms/(:num)/placeholders', 				'ConsentVersionsController::placeholders/$1');
	$routes->get('forms/(:num)/versions-data', 				'ConsentVersionsController::versionsData/$1');

	// Backward-compat redirects
	$routes->get('forms/(:num)', function($id){
		return redirect()->to(site_url('consent-master/forms'));
	});
	$routes->get('forms/(:num)/versions', function($id){
		return redirect()->to(site_url('consent-master/forms'));
	});

	// Instances
	$routes->get('instances/(:segment)/(:num)', 'ConsentInstancesController::index/$1/$2');
	$routes->post('instances/create', 'ConsentInstancesController::create');
	$routes->post('instances/(:num)/resend', 'ConsentInstancesController::resend/$1');
	$routes->post('instances/(:num)/expire', 'ConsentInstancesController::expire/$1');
});
