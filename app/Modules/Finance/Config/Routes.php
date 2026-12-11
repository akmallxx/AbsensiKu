<?php

$routes->group('admin/finance', ['filter' => ['AdminFilter', 'permission:finance.view']], function ($routes) {
    $routes->get('journals', '\Modules\Finance\Controllers\Admin\Accounting::index');
    $routes->post('journals/save', '\Modules\Finance\Controllers\Admin\Accounting::storeJournal', ['filter' => 'permission:finance.manage']);
    $routes->post('accounts/save', '\Modules\Finance\Controllers\Admin\Accounting::storeAccount', ['filter' => 'permission:finance.manage']);

    $routes->get('invoices', '\Modules\Finance\Controllers\Admin\Billing::index');
    $routes->get('invoices/print/(:segment)', '\Modules\Finance\Controllers\Admin\Billing::printInvoice/$1');
    $routes->post('invoices/save', '\Modules\Finance\Controllers\Admin\Billing::storeInvoice', ['filter' => 'permission:finance.manage']);
    $routes->get('bills/print/(:segment)', '\Modules\Finance\Controllers\Admin\Billing::printBill/$1');
    $routes->post('bills/save', '\Modules\Finance\Controllers\Admin\Billing::storeBill', ['filter' => 'permission:finance.manage']);
    $routes->post('payments/save', '\Modules\Finance\Controllers\Admin\Billing::recordPayment', ['filter' => 'permission:finance.manage']);
    $routes->post('partners/save', '\Modules\Finance\Controllers\Admin\Billing::storePartner', ['filter' => 'permission:finance.manage']);
});
