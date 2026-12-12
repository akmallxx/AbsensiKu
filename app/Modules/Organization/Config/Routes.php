<?php

$routes->group('admin', ['filter' => 'AdminFilter'], function ($routes) {
    $routes->get('organization/company', '\Modules\Organization\Controllers\Admin\Organization::company', ['filter' => 'permission:org.manage']);
    $routes->post('organization/company/save', '\Modules\Organization\Controllers\Admin\Organization::saveCompany', ['filter' => 'permission:org.manage']);
    $routes->post('organization/signers/save', '\Modules\Organization\Controllers\Admin\Organization::saveSigner', ['filter' => 'permission:org.manage']);
    $routes->post('organization/signers/save/(:segment)', '\Modules\Organization\Controllers\Admin\Organization::saveSigner/$1', ['filter' => 'permission:org.manage']);
    $routes->post('organization/signers/delete/(:segment)', '\Modules\Organization\Controllers\Admin\Organization::deleteSigner/$1', ['filter' => 'permission:org.manage']);

    $routes->get('departments/form', '\Modules\Organization\Controllers\Admin\Organization::departmentForm', ['filter' => 'permission:org.manage']);
    $routes->get('departments/form/(:segment)', '\Modules\Organization\Controllers\Admin\Organization::departmentForm/$1', ['filter' => 'permission:org.manage']);
    $routes->post('departments/save', '\Modules\Organization\Controllers\Admin\Organization::saveDepartment', ['filter' => 'permission:org.manage']);
    $routes->post('departments/save/(:segment)', '\Modules\Organization\Controllers\Admin\Organization::saveDepartment/$1', ['filter' => 'permission:org.manage']);
    $routes->post('departments/delete/(:segment)', '\Modules\Organization\Controllers\Admin\Organization::deleteDepartment/$1', ['filter' => 'permission:org.manage']);
});
