<?php

$routes->group('users', ['namespace' => 'Modules\Users\Controllers'], function ($routes) {
    $routes->get('/', 'UsersController::index');
    $routes->post('datatable', 'UsersController::datatable');
	$routes->get('create', 'UsersController::create');
    $routes->post('store', 'UsersController::store');
    $routes->get('edit/(:num)', 'UsersController::edit/$1');
    $routes->get('get/(:num)', 'UsersController::getUser/$1');
    $routes->post('update/(:num)', 'UsersController::update/$1');
    $routes->get('delete/(:num)', 'UsersController::delete/$1');
    $routes->post('toggle', 'UsersController::toggleStatus');
    $routes->post('reset-password/(:num)', 'UsersController::resetPassword/$1');
    $routes->post('send-welcome/(:num)', 'UsersController::sendWelcomeEmail/$1');
	$routes->post('check-unique', 'UsersController::checkUnique');
	$routes->post('ui/prefs/save', 'UiPrefsController::save');
	$routes->get('ui/prefs/get', 'UiPrefsController::get');
	$routes->get('opensolar/role-map', 'OpenSolarUsers::roleMap');
	$routes->post('opensolar/role-map/save', 'OpenSolarUsers::saveRoleMap');
});

$routes->group('user-profile', ['namespace' => 'Modules\Users\Controllers'], function ($routes) {
    
	$routes->get('/', 'UserProfileController::index');
    $routes->get('bank-detail', 'UserProfileController::bank_detail');
    $routes->get('employment-status', 'UserProfileController::employment_status');
    $routes->get('documents', 'UserProfileController::documents');
    $routes->get('change-password', 'UserProfileController::change_password');
	$routes->post('change-password', 'UserProfileController::changePasswordSave');
	
	// Admin access with user_id
    $routes->get('(:num)', 'UserProfileController::index/$1');
    $routes->get('(:num)/bank-detail', 'UserProfileController::bank_detail/$1');
    $routes->get('(:num)/employment-status', 'UserProfileController::employment_status/$1');
    $routes->get('(:num)/documents', 'UserProfileController::documents/$1');
	
	
    $routes->post('user_detail_post', 'UserProfileController::user_detail_post');
    $routes->post('bank_detail_post', 'UserProfileController::bank_detail_post');
    $routes->post('documents_post', 'UserProfileController::documents_post');
    $routes->post('documents/list', 'UserProfileController::getDocumentsList');
	$routes->post('documents/delete', 'UserProfileController::delete_document');
	$routes->post('upload-profile-photo', 'UserProfileController::upload_profile_photo');

	// API Tokens
	$routes->get('api-tokens',          'UserProfileController::apiTokens');
	$routes->post('api-tokens/generate', 'UserProfileController::generateToken');
	$routes->post('api-tokens/revoke',   'UserProfileController::revokeToken');

});

