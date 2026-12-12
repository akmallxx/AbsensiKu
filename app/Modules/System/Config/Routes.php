<?php

$routes->get('healthz', '\Modules\System\Controllers\Health::index');

$routes->group('api/v2', ['filter' => 'api_token'], function ($routes) {
    $routes->get('summary', '\Modules\System\Controllers\Api\Summary::index');
});

$routes->group('admin/system', ['filter' => ['AdminFilter', 'permission:system.rbac']], function ($routes) {
    $routes->get('roles', '\Modules\System\Controllers\Admin\SystemAdmin::roles');
    $routes->post('roles/create', '\Modules\System\Controllers\Admin\SystemAdmin::createRole');
    $routes->post('roles/delete/(:segment)', '\Modules\System\Controllers\Admin\SystemAdmin::deleteRole/$1');
    $routes->post('roles/permissions', '\Modules\System\Controllers\Admin\SystemAdmin::updateRolePermissions');
});

$routes->group('admin/api', ['filter' => ['AdminFilter', 'permission:system.rbac']], function ($routes) {
    $routes->get('tokens', '\Modules\System\Controllers\Admin\SystemAdmin::tokens');
    $routes->post('tokens/create', '\Modules\System\Controllers\Admin\SystemAdmin::createToken');
    $routes->post('tokens/revoke/(:segment)', '\Modules\System\Controllers\Admin\SystemAdmin::revokeToken/$1');
});
