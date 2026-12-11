<?php

$routes->group('admin/procurement', ['filter' => ['AdminFilter', 'permission:procurement.view']], function ($routes) {
    $routes->get('/', '\Modules\Procurement\Controllers\Admin\Procurement::index');
    $routes->post('pr/save', '\Modules\Procurement\Controllers\Admin\Procurement::storePR', ['filter' => 'permission:procurement.manage']);
    $routes->post('pr/status/(:segment)/(:segment)', '\Modules\Procurement\Controllers\Admin\Procurement::updatePRStatus/$1/$2', ['filter' => 'permission:procurement.approve']);
    $routes->post('po/save', '\Modules\Procurement\Controllers\Admin\Procurement::storePO', ['filter' => 'permission:procurement.manage']);
    $routes->post('po/receive/(:segment)', '\Modules\Procurement\Controllers\Admin\Procurement::receivePO/$1', ['filter' => 'permission:procurement.manage']);
});
