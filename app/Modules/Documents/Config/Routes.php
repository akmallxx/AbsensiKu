<?php

$routes->group('admin/documents', ['filter' => ['AdminFilter', 'permission:documents.view,documents.manage,documents.letterhead']], function ($routes) {
    $routes->get('/', '\Modules\Documents\Controllers\Admin\Documents::index', ['filter' => 'permission:documents.view,documents.manage']);
    $routes->get('form', '\Modules\Documents\Controllers\Admin\Documents::form', ['filter' => 'permission:documents.manage']);
    $routes->get('form/(:segment)', '\Modules\Documents\Controllers\Admin\Documents::form/$1', ['filter' => 'permission:documents.manage']);
    $routes->post('save', '\Modules\Documents\Controllers\Admin\Documents::save', ['filter' => 'permission:documents.manage']);
    $routes->post('save/(:segment)', '\Modules\Documents\Controllers\Admin\Documents::save/$1', ['filter' => 'permission:documents.manage']);
    $routes->post('status/(:segment)/(:segment)', '\Modules\Documents\Controllers\Admin\Documents::updateStatus/$1/$2', ['filter' => 'permission:documents.manage']);
    $routes->post('delete/(:segment)', '\Modules\Documents\Controllers\Admin\Documents::delete/$1', ['filter' => 'permission:documents.manage']);
    $routes->get('print/(:segment)', '\Modules\Documents\Controllers\Admin\Documents::printDoc/$1', ['filter' => 'permission:documents.view,documents.manage']);

    $routes->get('templates', '\Modules\Documents\Controllers\Admin\Documents::templates', ['filter' => 'permission:documents.manage']);
    $routes->post('templates/save', '\Modules\Documents\Controllers\Admin\Documents::saveTemplate', ['filter' => 'permission:documents.manage']);
    $routes->post('templates/save/(:segment)', '\Modules\Documents\Controllers\Admin\Documents::saveTemplate/$1', ['filter' => 'permission:documents.manage']);

    $routes->get('letterhead', '\Modules\Documents\Controllers\Admin\Documents::letterhead', ['filter' => 'permission:documents.letterhead,org.manage']);
    $routes->post('letterhead/save', '\Modules\Documents\Controllers\Admin\Documents::saveLetterhead', ['filter' => 'permission:documents.letterhead,org.manage']);
});
