<?php

$routes->group('auth', ['namespace' => 'Modules\Auth\Controllers'], function ($routes) {
    $routes->get('login', 'AuthController::login');
    $routes->post('login', 'AuthController::attemptLogin');
    $routes->get('register', 'AuthController::register');
    $routes->post('register', 'AuthController::attemptRegister');
    $routes->get('logout', 'AuthController::logout');

    // Forgot / Reset password
    $routes->get('forgot-password', 'AuthController::forgotPassword');
    $routes->post('forgot-password', 'AuthController::attemptForgotPassword');
    $routes->get('reset-password', 'AuthController::resetPassword');
    $routes->post('reset-password', 'AuthController::attemptResetPassword');

    // Change password (force-reset or voluntary)
    $routes->get('change-password', 'AuthController::changePassword');
    $routes->post('change-password', 'AuthController::attemptChangePassword');

    // Session management (AJAX)
    $routes->get('sessions', 'AuthController::sessions');
    $routes->post('sessions/destroy', 'AuthController::destroySession');
    $routes->post('sessions/destroy-others', 'AuthController::destroyOtherSessions');
});

$routes->get('login', '\Modules\Auth\Controllers\AuthController::login');
$routes->get('logout', '\Modules\Auth\Controllers\AuthController::logout');