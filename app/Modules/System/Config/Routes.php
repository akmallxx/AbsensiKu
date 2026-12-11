<?php

$routes->group('api/v2', ['filter' => 'api_token'], function ($routes) {
    $routes->get('summary', '\Modules\System\Controllers\Api\Summary::index');
});

$routes->group('admin/system', ['filter' => ['AdminFilter', 'permission:system.rbac']], function ($routes) {
    $routes->get('roles', '\Modules\System\Controllers\Admin\SystemAdmin::roles');
    $routes->post('roles/permissions', '\Modules\System\Controllers\Admin\SystemAdmin::updateRolePermissions');
});

$routes->group('admin/api', ['filter' => ['AdminFilter', 'permission:system.rbac']], function ($routes) {
    $routes->get('tokens', '\Modules\System\Controllers\Admin\SystemAdmin::tokens');
    $routes->post('tokens/create', '\Modules\System\Controllers\Admin\SystemAdmin::createToken');
    $routes->post('tokens/revoke/(:segment)', '\Modules\System\Controllers\Admin\SystemAdmin::revokeToken/$1');
});
