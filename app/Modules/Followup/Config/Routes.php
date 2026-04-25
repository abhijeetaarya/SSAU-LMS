<?php

$routes->group('followup', ['namespace' => 'Modules\Followup\Controllers', 'filter' => 'adminAcl:perm,leads.feedback'], function($routes){
    $routes->post('/', 						'FollowupController::index');
    $routes->post('save', 					'FollowupController::save');
	//$routes->get('timeline/(:num)', 		'FollowupController::timeline/$1');
    $routes->get('queue', 					'FollowupController::queuePage');
	$routes->get('queue/data', 				'FollowupController::queueData');
	$routes->post('quick', 					'FollowupController::quick');
	$routes->get('history', 				'FollowupController::history');
	$routes->get('reopen', 					'FollowupController::reopen');
	$routes->get('templates', 				'FollowupController::templates');
	$routes->post('send-reminder',			'FollowupController::sendReminder');
	$routes->get('reminder-templates',		'FollowupController::reminderTemplates');
	$routes->get('planner', 				'FollowupPlannerController::index');
    $routes->get('planner/data', 			'FollowupPlannerController::data');
    $routes->get('notifications', 			'NotificationController::index');
    $routes->post('notifications/read', 	'NotificationController::markRead');
    $routes->post('notifications/read-all', 'NotificationController::readAll');

});

// Closer review (manager only)
$routes->group('closer-review', ['namespace' => 'Modules\Followup\Controllers', 'filter' => 'adminAcl:perm,sidebar.final_closer'], function($routes){
    $routes->get('/',       'CloserReviewController::index');
    $routes->post('action', 'CloserReviewController::action');
});
