<?php

$routes->group('api', ['filter' => 'api_token'], function ($routes) {
    $routes->resource('jabatan', ['controller' => '\Modules\Jabatan\Controllers\Api\Jabatan']);
});

$routes->group('admin', ['filter' => 'AdminFilter'], function ($routes) {
    $routes->get('jabatan', '\Modules\Jabatan\Controllers\Admin\Jabatan::index', ['filter' => 'permission:org.manage,hr.employee.view']);
    $routes->get('jabatan/form', '\Modules\Jabatan\Controllers\Admin\Jabatan::form', ['filter' => 'permission:org.manage']);
    $routes->get('jabatan/form/(:segment)', '\Modules\Jabatan\Controllers\Admin\Jabatan::form/$1', ['filter' => 'permission:org.manage']);
    $routes->post('jabatan/save', '\Modules\Jabatan\Controllers\Admin\Jabatan::save', ['filter' => 'permission:org.manage']);
    $routes->post('jabatan/save/(:segment)', '\Modules\Jabatan\Controllers\Admin\Jabatan::save/$1', ['filter' => 'permission:org.manage']);
    $routes->post('jabatan/delete/(:segment)', '\Modules\Jabatan\Controllers\Admin\Jabatan::delete/$1', ['filter' => 'permission:org.manage']);
});
