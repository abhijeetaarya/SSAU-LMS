<?php

// ─── Product Documents (Document Center) ───
$routes->group('product-documents', ['namespace' => 'Modules\DocumentCenter\Controllers', 'filter' => 'adminAcl:perm,utility.product_document_access
' ], function ($routes) {
    $routes->get('/',               'ProductDocumentsController::index');
    $routes->post('datatable',      'ProductDocumentsController::datatable');
    $routes->get('preview/(:num)',  'ProductDocumentsController::preview/$1');
    $routes->get('download/(:num)', 'ProductDocumentsController::download/$1');
    $routes->get('filters',         'ProductDocumentsController::filters');
});

// ─── Documents Library (Dropbox-style File Manager) ───
$routes->group('documents-library', [ 'namespace' => 'Modules\DocumentCenter\Controllers', 'filter'    => 'adminAcl:perm,utility.usefull_document_access'], function ($routes) {
    // Folder navigation
    $routes->get('/',                       'DocumentsLibraryController::index');
    $routes->get('folder/(:num)',           'DocumentsLibraryController::folder/$1');
    $routes->post('folder/create',          'DocumentsLibraryController::createFolder');
    $routes->post('folder/rename',          'DocumentsLibraryController::renameFolder');
    $routes->post('folder/delete',          'DocumentsLibraryController::deleteFolder');
    // File operations
    $routes->post('upload',                 'DocumentsLibraryController::upload');
    $routes->get('download/(:num)',         'DocumentsLibraryController::download/$1');
    $routes->get('preview/(:num)',          'DocumentsLibraryController::preview/$1');
    $routes->post('rename',                 'DocumentsLibraryController::renameFile');
    $routes->post('delete',                 'DocumentsLibraryController::deleteFile');
    $routes->post('move',                   'DocumentsLibraryController::moveFile');
    // Search
    $routes->get('search',                  'DocumentsLibraryController::search');
    // Admin: access management (superadmin/manager only)
    $routes->get('access/(:num)',           'DocumentsLibraryController::accessSettings/$1');
    $routes->post('access/save',            'DocumentsLibraryController::saveAccess');
});
