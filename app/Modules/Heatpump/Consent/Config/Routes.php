<?php

/*
|--------------------------------------------------------------------------
| Heatpump Consent Routes
|--------------------------------------------------------------------------
| HP consent reuses the existing CI4 Consent module for the public flow
| (customer-consent/:token). This route group only handles internal
| actions: creating/sending consent instances for HP leads.
*/

$routes->group('hp/consent', [
    'namespace' => 'Modules\Heatpump\Consent\Controllers',
    'filter'    => 'adminAcl:perm,heatpump.access',
], function ($routes) {
    $routes->post('send',           'HpConsentController::sendConsent');
    $routes->get('status/(:num)',   'HpConsentController::status/$1');
});
