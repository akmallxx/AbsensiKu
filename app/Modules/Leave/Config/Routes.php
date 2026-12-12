<?php

$routes->group('admin', ['filter' => 'AdminFilter'], function ($routes) {
    $routes->post('leave/allocate', '\Modules\Leave\Controllers\Admin\Leave::allocate', ['filter' => 'permission:leave.approve,hr.employee.manage']);

    $routes->get('shifts', '\Modules\Leave\Controllers\Admin\Shifts::index', ['filter' => 'permission:attendance.manage']);
    $routes->get('shifts/form', '\Modules\Leave\Controllers\Admin\Shifts::form', ['filter' => 'permission:attendance.manage']);
    $routes->get('shifts/form/(:segment)', '\Modules\Leave\Controllers\Admin\Shifts::form/$1', ['filter' => 'permission:attendance.manage']);
    $routes->post('shifts/save', '\Modules\Leave\Controllers\Admin\Shifts::save', ['filter' => 'permission:attendance.manage']);
    $routes->post('shifts/save/(:segment)', '\Modules\Leave\Controllers\Admin\Shifts::save/$1', ['filter' => 'permission:attendance.manage']);
    $routes->post('shifts/delete/(:segment)', '\Modules\Leave\Controllers\Admin\Shifts::delete/$1', ['filter' => 'permission:attendance.manage']);
    $routes->post('shifts/assign', '\Modules\Leave\Controllers\Admin\Shifts::assign', ['filter' => 'permission:attendance.manage']);

    $routes->get('overtimes', '\Modules\Leave\Controllers\Admin\Overtimes::index', ['filter' => 'permission:attendance.manage']);
    $routes->post('overtimes/save', '\Modules\Leave\Controllers\Admin\Overtimes::storeOvertime', ['filter' => 'permission:attendance.manage']);
    $routes->post('overtimes/status/(:segment)/(:segment)', '\Modules\Leave\Controllers\Admin\Overtimes::updateOvertimeStatus/$1/$2', ['filter' => 'permission:attendance.manage']);
    $routes->post('corrections/save', '\Modules\Leave\Controllers\Admin\Overtimes::storeCorrection', ['filter' => 'permission:attendance.manage']);
    $routes->post('corrections/status/(:segment)/(:segment)', '\Modules\Leave\Controllers\Admin\Overtimes::updateCorrectionStatus/$1/$2', ['filter' => 'permission:attendance.manage']);
});
