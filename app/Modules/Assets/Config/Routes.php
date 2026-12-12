<?php

$routes->group('admin/assets', ['filter' => ['AdminFilter', 'permission:assets.view']], function ($routes) {
    $routes->get('/', '\Modules\Assets\Controllers\Admin\Assets::index');
    $routes->post('save', '\Modules\Assets\Controllers\Admin\Assets::storeAsset', ['filter' => 'permission:assets.manage']);
    $routes->post('assign', '\Modules\Assets\Controllers\Admin\Assets::assignAsset', ['filter' => 'permission:assets.manage']);
    $routes->post('return/(:segment)', '\Modules\Assets\Controllers\Admin\Assets::returnAsset/$1', ['filter' => 'permission:assets.manage']);

    $routes->post('items/save', '\Modules\Assets\Controllers\Admin\Assets::storeInventoryItem', ['filter' => 'permission:assets.manage']);
    $routes->post('items/move', '\Modules\Assets\Controllers\Admin\Assets::moveStock', ['filter' => 'permission:assets.manage']);
});
