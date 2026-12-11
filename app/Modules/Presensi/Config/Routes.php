<?php

$routes->group('api', ['filter' => 'api_token'], function ($routes) {
    $routes->resource('rekap_presensi', ['controller' => '\Modules\Presensi\Controllers\Api\RekapHarian']);
});

$routes->group('admin', ['filter' => 'AdminFilter'], function ($routes) {
    $routes->get('rekap_harian', '\Modules\Presensi\Controllers\Admin\RekapHarian::index', ['filter' => 'permission:attendance.manage']);
    $routes->get('rekap_harian/form', '\Modules\Presensi\Controllers\Admin\RekapHarian::form', ['filter' => 'permission:attendance.manage']);
    $routes->get('rekap_harian/form/(:segment)', '\Modules\Presensi\Controllers\Admin\RekapHarian::form/$1', ['filter' => 'permission:attendance.manage']);
    $routes->post('rekap_harian/save', '\Modules\Presensi\Controllers\Admin\RekapHarian::save', ['filter' => 'permission:attendance.manage']);
    $routes->post('rekap_harian/save/(:segment)', '\Modules\Presensi\Controllers\Admin\RekapHarian::save/$1', ['filter' => 'permission:attendance.manage']);
    $routes->post('rekap_harian/delete/(:segment)', '\Modules\Presensi\Controllers\Admin\RekapHarian::delete/$1', ['filter' => 'permission:attendance.manage']);
    $routes->get('rekap_harian/detail/(:segment)', '\Modules\Presensi\Controllers\Admin\RekapHarian::detail/$1', ['filter' => 'permission:attendance.manage']);
    $routes->get('rekap_harian/(:num)/(:num)', '\Modules\Presensi\Controllers\Admin\RekapHarian::index/$1/$2', ['filter' => 'permission:attendance.manage']);

    $routes->group('', ['namespace' => '\Modules\Presensi\Controllers\Admin', 'filter' => 'permission:attendance.manage'], function ($routes) {
        $routes->get('rekap_bulanan', 'RekapBulanan::index');
        $routes->get('rekap_bulanan/exportToCSV', 'RekapBulanan::exportToCSV');
    });
});

$routes->group('', ['filter' => 'PegawaiFilter'], function ($routes) {
    $routes->get('rekap_presensi', '\Modules\Presensi\Controllers\Pegawai\RekapPresensi::index');
    $routes->get('my/corrections', '\Modules\Presensi\Controllers\Pegawai\Corrections::index');
    $routes->post('my/corrections/save', '\Modules\Presensi\Controllers\Pegawai\Corrections::save');
    $routes->post('my/corrections/delete/(:segment)', '\Modules\Presensi\Controllers\Pegawai\Corrections::delete/$1');
});
