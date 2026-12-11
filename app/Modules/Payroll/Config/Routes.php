<?php

$routes->group('admin', ['filter' => 'AdminFilter'], function ($routes) {
    $routes->get('payroll', '\Modules\Payroll\Controllers\Admin\Payroll::index', ['filter' => 'permission:payroll.view']);
    $routes->post('payroll/generate', '\Modules\Payroll\Controllers\Admin\Payroll::generate', ['filter' => 'permission:payroll.manage']);
    $routes->get('payroll/show/(:segment)', '\Modules\Payroll\Controllers\Admin\Payroll::show/$1', ['filter' => 'permission:payroll.view']);
    $routes->post('payroll/status/(:segment)/(:segment)', '\Modules\Payroll\Controllers\Admin\Payroll::updateStatus/$1/$2', ['filter' => 'permission:payroll.approve']);
    $routes->post('payroll/run/recalculate/(:segment)', '\Modules\Payroll\Controllers\Admin\Payroll::recalculate/$1', ['filter' => 'permission:payroll.manage']);
    $routes->post('payroll/run/delete/(:segment)', '\Modules\Payroll\Controllers\Admin\Payroll::deleteRun/$1', ['filter' => 'permission:payroll.manage']);
    $routes->post('payroll/run/item/save/(:segment)', '\Modules\Payroll\Controllers\Admin\Payroll::saveRunItem/$1', ['filter' => 'permission:payroll.manage']);
    $routes->get('payroll/export/(:segment)', '\Modules\Payroll\Controllers\Admin\Payroll::exportCsv/$1', ['filter' => 'permission:payroll.view']);
    $routes->get('payroll/payslip/(:segment)', '\Modules\Payroll\Controllers\Admin\Payroll::payslip/$1', ['filter' => 'permission:payroll.view']);

    $routes->post('payroll/salary/save', '\Modules\Payroll\Controllers\Admin\Payroll::saveSalary', ['filter' => 'permission:payroll.manage']);
    $routes->post('payroll/salary/delete/(:segment)', '\Modules\Payroll\Controllers\Admin\Payroll::deleteSalary/$1', ['filter' => 'permission:payroll.manage']);
    $routes->post('payroll/component/save', '\Modules\Payroll\Controllers\Admin\Payroll::saveComponent', ['filter' => 'permission:payroll.manage']);
    $routes->post('payroll/component/save/(:segment)', '\Modules\Payroll\Controllers\Admin\Payroll::saveComponent/$1', ['filter' => 'permission:payroll.manage']);
    $routes->post('payroll/component/delete/(:segment)', '\Modules\Payroll\Controllers\Admin\Payroll::deleteComponent/$1', ['filter' => 'permission:payroll.manage']);
    $routes->post('payroll/settings/save', '\Modules\Payroll\Controllers\Admin\Payroll::saveSettings', ['filter' => 'permission:payroll.manage']);

    $routes->get('reimbursements', '\Modules\Payroll\Controllers\Admin\Reimbursements::index', ['filter' => 'permission:payroll.view,finance.view']);
    $routes->post('reimbursements/save', '\Modules\Payroll\Controllers\Admin\Reimbursements::save', ['filter' => 'permission:payroll.manage,finance.manage']);
    $routes->post('reimbursements/status/(:segment)/(:segment)', '\Modules\Payroll\Controllers\Admin\Reimbursements::updateStatus/$1/$2', ['filter' => 'permission:payroll.approve,finance.manage']);
});

$routes->group('my', ['filter' => 'PegawaiFilter'], function ($routes) {
    $routes->get('payslips', '\Modules\Payroll\Controllers\Pegawai\SelfPayroll::payslips');
    $routes->get('payslips/(:segment)', '\Modules\Payroll\Controllers\Pegawai\SelfPayroll::payslipDetail/$1');
    $routes->get('reimbursements', '\Modules\Payroll\Controllers\Pegawai\SelfPayroll::reimbursements');
    $routes->post('reimbursements/save', '\Modules\Payroll\Controllers\Pegawai\SelfPayroll::saveReimbursement');
});
