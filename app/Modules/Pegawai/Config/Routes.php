<?php

$routes->group('api', ['filter' => 'api_token'], function ($routes) {
    $routes->resource('pegawai', ['controller' => '\Modules\Pegawai\Controllers\Api\Pegawai']);
});

$routes->group('admin', ['filter' => 'AdminFilter'], function ($routes) {
    $routes->get('data_pegawai', '\Modules\Pegawai\Controllers\Admin\DataPegawai::index', ['filter' => 'permission:hr.employee.view']);
    $routes->get('data_pegawai/form', '\Modules\Pegawai\Controllers\Admin\DataPegawai::form', ['filter' => 'permission:hr.employee.manage']);
    $routes->get('data_pegawai/form/(:segment)', '\Modules\Pegawai\Controllers\Admin\DataPegawai::form/$1', ['filter' => 'permission:hr.employee.manage']);
    $routes->post('data_pegawai/save', '\Modules\Pegawai\Controllers\Admin\DataPegawai::save', ['filter' => 'permission:hr.employee.manage']);
    $routes->post('data_pegawai/save/(:segment)', '\Modules\Pegawai\Controllers\Admin\DataPegawai::save/$1', ['filter' => 'permission:hr.employee.manage']);
    $routes->post('data_pegawai/delete/(:segment)', '\Modules\Pegawai\Controllers\Admin\DataPegawai::delete/$1', ['filter' => 'permission:hr.employee.manage']);
    $routes->get('data_pegawai/detail/(:segment)', '\Modules\Pegawai\Controllers\Admin\DataPegawai::detail/$1', ['filter' => 'permission:hr.employee.view']);
    $routes->post('data_pegawai/face/save/(:segment)', '\Modules\Pegawai\Controllers\Admin\DataPegawai::saveFace/$1', ['filter' => 'permission:hr.employee.manage']);
    $routes->post('data_pegawai/face/delete/(:segment)/(:segment)', '\Modules\Pegawai\Controllers\Admin\DataPegawai::deleteFace/$1/$2', ['filter' => 'permission:hr.employee.manage']);
});

$routes->group('', ['filter' => 'PegawaiFilter'], function ($routes) {
    $routes->get('profile', '\Modules\Pegawai\Controllers\Pegawai\Profile::index');
    $routes->get('profile/edit', '\Modules\Pegawai\Controllers\Pegawai\Profile::edit');
    $routes->post('profile/update', '\Modules\Pegawai\Controllers\Pegawai\Profile::update');

    $routes->get('my/profile', '\Modules\Pegawai\Controllers\Pegawai\Profile::index');
    $routes->get('my/profile/edit', '\Modules\Pegawai\Controllers\Pegawai\Profile::edit');
    $routes->post('my/profile/update', '\Modules\Pegawai\Controllers\Pegawai\Profile::update');
    $routes->get('my/face', '\Modules\Pegawai\Controllers\Pegawai\FaceProfile::index');
    $routes->post('my/face/save', '\Modules\Pegawai\Controllers\Pegawai\FaceProfile::save');
});
