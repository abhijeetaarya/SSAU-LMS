<?php

$routes->group('testing', ['namespace' => 'Modules\Testing\Controllers'], function ($routes) {
    $routes->get('/', 'VendorsController::index');
    $routes->get('solar-api', 'SolarApiTest::index');
});

$routes->get('mail-test/send-now', '\Modules\Testing\Controllers\MailTest::sendEmailNow');
$routes->get('mail-test/send-queue', '\Modules\Testing\Controllers\MailTest::sendEmailQueue');
$routes->get('sms-test/send', '\Modules\Testing\Controllers\SMSTest::sendSMS');