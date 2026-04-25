<?php

$routes->group('salesform', ['namespace' => 'Modules\Salesform\Controllers', 'filter' => 'adminAcl:perm,leads.salesform'], function($routes){
    $routes->get('(:num)', 'SalesformController::index/$1');
	$routes->post('salesform_post', 'SalesformController::salesform_post');
	$routes->get('section/(:num)/(:segment)', 'SalesformController::section/$1/$2');
});


$routes->group('salesform-api', ['namespace' => 'Modules\Salesform\Controllers'], function($routes){
	$routes->post('create_new_system', 				'SalesformAjaxController::create_new_system');
	$routes->post('delete_system', 					'SalesformAjaxController::delete_system');
	$routes->post('clone_system', 					'SalesformAjaxController::clone_system');
	$routes->post('system_product_log', 			'SalesformAjaxController::system_product_log');
	$routes->post('product_form', 					'SalesformAjaxController::product_form');
	$routes->post('product_form_inline', 			'SalesformAjaxController::product_form_inline');
	$routes->post('product_form_post', 				'SalesformAjaxController::product_form_post');
	$routes->post('system_pricing_detail', 			'SalesformAjaxController::system_pricing_detail');
	$routes->post('system_pricing_form', 			'SalesformAjaxController::system_pricing_form');
	$routes->post('pricing_form_inline', 			'SalesformAjaxController::pricing_form_inline');
	$routes->post('pricing_form_post', 				'SalesformAjaxController::pricing_form_post');
	$routes->post('system_pricing_log', 			'SalesformAjaxController::system_pricing_log');
	$routes->post('after_sale_pricing_form', 		'SalesformAjaxController::after_sale_pricing_form');
	$routes->post('after_sale_pricing_form_post', 	'SalesformAjaxController::after_sale_pricing_form_post');
	$routes->post('delete_after_sale_cost', 		'SalesformAjaxController::delete_after_sale_cost');
	$routes->post('payment_form', 					'PaymentController::payment_form');
	$routes->post('payment_form_post', 				'PaymentController::payment_form_post');
	$routes->post('delete_payment_data', 			'PaymentController::delete_payment_data');
	$routes->post('consent_form', 					'SalesformAjaxController::consent_form');
	$routes->post('consent_form_post', 				'SalesformAjaxController::consent_form_post');
	$routes->get('mark_consent_expired/(:num)', 	'SalesformAjaxController::mark_consent_expired/$1');
	$routes->post('check_product_dependencies', 	'SalesformAjaxController::check_product_dependencies');
	$routes->post('remarks_form', 					'SalesformAjaxController::remarks_form');
	$routes->post('remarks_form_post', 				'SalesformAjaxController::remarks_form_post');
	$routes->post('mark-task-complete', 			'SalesformAjaxController::task_complete');
	$routes->post('reopen-task', 					'SalesformAjaxController::task_reopen');
	$routes->post('task-log',			    		'SalesformAjaxController::task_log');
	$routes->post('lead-task-log', 					'SalesformAjaxController::lead_task_log');
	$routes->post('task-reminder', 					'SalesformAjaxController::task_reminder');
	$routes->post('task-reminder-save', 			'SalesformAjaxController::task_reminder_save');
	$routes->post('change_case_status', 		'SalesformAjaxController::change_case_status');
	$routes->post('status_history', 			'SalesformAjaxController::status_history');
	$routes->post('add_status_remark', 			'SalesformAjaxController::add_status_remark');
	$routes->post('save_individual_status', 	'SalesformAjaxController::save_individual_status');
	$routes->post('change_department', 			'SalesformAjaxController::change_department');
	$routes->post('dept_status_options', 		'SalesformAjaxController::dept_status_options');
	$routes->post('dept_status_log', 			'SalesformAjaxController::dept_status_log');
	$routes->post('pit_assign', 				'SalesformAjaxController::pit_assign');
	$routes->post('pit_unassign', 				'SalesformAjaxController::pit_unassign');
	$routes->post('pit_mark_completed', 		'SalesformAjaxController::pit_mark_completed');
	$routes->post('pit_log', 					'SalesformAjaxController::pit_log');
	$routes->post('save_stc_data', 				'SalesformAjaxController::save_stc_data');
	$routes->post('approve_manually', 			'SalesformAjaxController::approve_manually');
	$routes->post('approve_manually_systems', 	'SalesformAjaxController::approve_manually_systems');
	$routes->post('revoke_approval', 			'SalesformAjaxController::revoke_approval');
	$routes->post('save_commission', 			'SalesformAjaxController::save_commission');
	$routes->post('save_commission_payment', 	'SalesformAjaxController::save_commission_payment');
	$routes->post('delete_commission_payment', 	'SalesformAjaxController::delete_commission_payment');
	$routes->post('get_commission_payment', 	'SalesformAjaxController::get_commission_payment');
	$routes->post('send_document_request', 		'SalesformAjaxController::send_document_request');
	$routes->post('save_supplier', 				'SalesformAjaxController::save_supplier');
	$routes->post('delete_supplier', 			'SalesformAjaxController::delete_supplier');
	$routes->post('supplier_list', 				'SalesformAjaxController::supplier_list');
	$routes->post('get_installer_employees', 	'SalesformAjaxController::get_installer_employees');
	$routes->post('save_installer_detail', 		'SalesformAjaxController::save_installer_detail');
	$routes->post('get_job_detail', 			'SalesformAjaxController::get_job_detail');
	$routes->post('save_serial_number', 		'SalesformAjaxController::save_serial_number');
	$routes->post('save_serial_numbers_bulk', 	'SalesformAjaxController::save_serial_numbers_bulk');
	$routes->post('upload_panel_layout', 		'SalesformAjaxController::upload_panel_layout');
	$routes->post('delete_panel_layout', 		'SalesformAjaxController::delete_panel_layout');
	$routes->post('save_designed_layout', 		'SalesformAjaxController::save_designed_layout');
	$routes->post('get_lead_coordinates', 		'SalesformAjaxController::get_lead_coordinates');
	$routes->post('fetch_solar_roi', 			'SalesformAjaxController::fetch_solar_roi');
	$routes->post('delete_serial_number', 		'SalesformAjaxController::delete_serial_number');
	$routes->post('save_suppliers_bulk', 		'SalesformAjaxController::save_suppliers_bulk');
	$routes->post('push_bs_api', 				'SalesformAjaxController::push_bs_api');
	$routes->post('remove_bs_api', 			'SalesformAjaxController::remove_bs_api');
	$routes->post('notify_installer', 			'SalesformAjaxController::notify_installer');
	$routes->post('push_gosolar', 				'SalesformAjaxController::push_gosolar');
	$routes->post('push_pylon', 				'SalesformAjaxController::push_pylon');
	$routes->post('pylon_status', 				'SalesformAjaxController::pylon_status');
	$routes->post('map_pylon', 					'SalesformAjaxController::map_pylon');
	$routes->post('sync_pylon', 				'SalesformAjaxController::sync_pylon');
	$routes->post('pylon_unlinked_projects', 	'SalesformAjaxController::pylon_unlinked_projects');
	$routes->post('apply_pylon_pricing', 		'SalesformAjaxController::apply_pylon_pricing');
	$routes->post('send_rebate_update_sms', 	'SalesformAjaxController::send_rebate_update_sms');
	$routes->post('send_rebate_status_sms', 	'SalesformAjaxController::send_rebate_status_sms');
	$routes->post('lock-acquire', 				'SalesformAjaxController::lock_acquire');
	$routes->post('lock-heartbeat', 			'SalesformAjaxController::lock_heartbeat');
	$routes->post('lock-release', 				'SalesformAjaxController::lock_release');
	$routes->post('lock-takeover', 				'SalesformAjaxController::lock_takeover');
});

$routes->group('alternate_contact', ['namespace' => 'Modules\Salesform\Controllers'], function($routes){
	$routes->post("alternate_contact_form", "AlternateContactController::alternate_contact_form");
	$routes->post("form_post", "AlternateContactController::form_post");
	$routes->post("contact_list", "AlternateContactController::contact_list");
});

$routes->group('opensolar-api', ['namespace' => 'Modules\Salesform\Controllers'], function($routes){
	$routes->post('push', 'OpensolarController::pushLead');
	$routes->get('pull/(:num)', 'OpensolarController::pullLead/$1');
});

$routes->group("upload-documents", ["namespace" => "\Modules\Salesform\Controllers"], function ($routes) {
	$routes->post("upload_document_form", 		"UploadDocuments::upload_form");
	$routes->post("(:num)", 					"UploadDocuments::index/$1");
	$routes->post("upload_files",				"UploadDocuments::upload_files");
	$routes->post("delete_files", 				"UploadDocuments::delete_files");
	$routes->post("rename_file", 				"UploadDocuments::rename_file");
	$routes->post("update_file_type", 			"UploadDocuments::update_file_type");
	$routes->post("document_request_form", 		"UploadDocuments::document_request_form");
	$routes->post("share_with_customer", 		"UploadDocuments::share_with_customer");
});

$routes->group('salesform-video', ['namespace' => 'Modules\Salesform\Controllers'], static function ($routes) {
    $routes->get('lead/(:num)/(:segment)', 'LeadVideoController::create/$1/$2');
    $routes->post('save', 'LeadVideoController::save');
});


$routes->group('salesform/image-gallery', ['namespace' => 'Modules\Salesform\Controllers'], static function($routes) {
    // actions first (avoid collision with (:num))
    $routes->get('download/(:num)',              'ImageGallery::download/$1');        // imageId
    $routes->post('delete/(:num)',               'ImageGallery::delete/$1');          // imageId

    $routes->get('ajax/(:num)/(:num)/(:num)',    'ImageGallery::ajaxFolder/$1/$2/$3'); // leadId/sid/folderId

    $routes->get('folder/(:num)/(:num)/(:num)',  'ImageGallery::folder/$1/$2/$3');    // leadId/sid/folderId
    $routes->post('upload/(:num)/(:num)/(:num)', 'ImageGallery::upload/$1/$2/$3');   // leadId/sid/folderId

    // gallery page
    $routes->get('(:num)/(:num)',                'ImageGallery::index/$1/$2');        // leadId/sid
    $routes->get('(:num)',                       'ImageGallery::index/$1');           // leadId
});
