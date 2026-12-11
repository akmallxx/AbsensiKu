<?php

$routes->group('api', ['filter' => 'api_token'], function ($routes) {
    $routes->resource('lokasi_presensi', ['controller' => '\Modules\LokasiPresensi\Controllers\Api\LokasiPresensi']);
});

$routes->group('admin', ['filter' => 'AdminFilter'], function ($routes) {
    $routes->get('lokasi_presensi', '\Modules\LokasiPresensi\Controllers\Admin\LokasiPresensi::index', ['filter' => 'permission:org.manage']);
    $routes->get('lokasi_presensi/form', '\Modules\LokasiPresensi\Controllers\Admin\LokasiPresensi::form', ['filter' => 'permission:org.manage']);
    $routes->get('lokasi_presensi/form/(:segment)', '\Modules\LokasiPresensi\Controllers\Admin\LokasiPresensi::form/$1', ['filter' => 'permission:org.manage']);
    $routes->post('lokasi_presensi/save', '\Modules\LokasiPresensi\Controllers\Admin\LokasiPresensi::save', ['filter' => 'permission:org.manage']);
    $routes->post('lokasi_presensi/save/(:segment)', '\Modules\LokasiPresensi\Controllers\Admin\LokasiPresensi::save/$1', ['filter' => 'permission:org.manage']);
    $routes->post('lokasi_presensi/delete/(:segment)', '\Modules\LokasiPresensi\Controllers\Admin\LokasiPresensi::delete/$1', ['filter' => 'permission:org.manage']);
    $routes->get('lokasi_presensi/detail/(:segment)', '\Modules\LokasiPresensi\Controllers\Admin\LokasiPresensi::detail/$1', ['filter' => 'permission:org.manage']);
    $routes->post('lokasi_presensi/holidays/save', '\Modules\LokasiPresensi\Controllers\Admin\LokasiPresensi::saveHoliday', ['filter' => 'permission:org.manage']);
    $routes->post('lokasi_presensi/holidays/delete/(:segment)', '\Modules\LokasiPresensi\Controllers\Admin\LokasiPresensi::deleteHoliday/$1', ['filter' => 'permission:org.manage']);
});
