<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Idempotent ERP seed script for RBAC roles/permissions, single company + multi-branch sync,
 * departments, shifts, leave types, salary components, and Indonesian COA accounts.
 */
class ErpSeeder extends Seeder
{
    public function run()
    {
        $now = date('Y-m-d H:i:s');

        // 1. Roles
        $roles = [
            ['code' => 'super_admin',        'name' => 'Super Admin',        'description' => 'Akses penuh seluruh modul ERP',                  'is_system' => 1],
            ['code' => 'hr_manager',         'name' => 'HR Manager',         'description' => 'Kelola pegawai, presensi, cuti, dan payroll',     'is_system' => 1],
            ['code' => 'finance_manager',    'name' => 'Finance Manager',    'description' => 'Kelola COA, jurnal, invoice, bill, dan payroll',  'is_system' => 1],
            ['code' => 'operations_manager', 'name' => 'Operations Manager', 'description' => 'Kelola procurement, PO, aset, dan stok barang',   'is_system' => 1],
            ['code' => 'employee',           'name' => 'Employee',           'description' => 'Akses self-service presensi, cuti, dan slip gaji','is_system' => 1],
        ];
        foreach ($roles as $r) {
            if (! $this->db->table('sys_roles')->where('code', $r['code'])->get()->getRowArray()) {
                $r['created_at'] = $now;
                $r['updated_at'] = $now;
                $this->db->table('sys_roles')->insert($r);
            }
        }

        // 2. Permissions
        $permissions = [
            ['code' => 'dashboard.admin',    'module' => 'Core',         'label' => 'Dashboard Manajemen'],
            ['code' => 'hr.employee.view',   'module' => 'HR',           'label' => 'Lihat Direktori Pegawai'],
            ['code' => 'hr.employee.manage', 'module' => 'HR',           'label' => 'Kelola Pegawai'],
            ['code' => 'attendance.manage',  'module' => 'Attendance',   'label' => 'Kelola Presensi, Shift & Lembur'],
            ['code' => 'leave.approve',      'module' => 'Leave',        'label' => 'Setujui Cuti & Saldo Cuti'],
            ['code' => 'payroll.view',       'module' => 'Payroll',      'label' => 'Lihat Payroll & Reimburse'],
            ['code' => 'payroll.manage',     'module' => 'Payroll',      'label' => 'Proses & Atur Gaji'],
            ['code' => 'payroll.approve',    'module' => 'Payroll',      'label' => 'Kunci & Bayar Payroll'],
            ['code' => 'finance.view',       'module' => 'Finance',      'label' => 'Lihat Jurnal, Invoice & Tagihan'],
            ['code' => 'finance.manage',     'module' => 'Finance',      'label' => 'Posting Jurnal & Pembayaran'],
            ['code' => 'procurement.view',   'module' => 'Procurement',  'label' => 'Lihat PR & PO'],
            ['code' => 'procurement.manage', 'module' => 'Procurement',  'label' => 'Buat PO & Terima Barang'],
            ['code' => 'procurement.approve','module' => 'Procurement',  'label' => 'Setujui Purchase Request'],
            ['code' => 'assets.view',         'module' => 'Assets',       'label' => 'Lihat Aset & Stok'],
            ['code' => 'assets.manage',       'module' => 'Assets',       'label' => 'Kelola Aset & Mutasi Stok'],
            ['code' => 'documents.view',      'module' => 'Documents',    'label' => 'Lihat Arsip & Cetak Dokumen'],
            ['code' => 'documents.manage',    'module' => 'Documents',    'label' => 'Buat Dokumen & Kelola Template'],
            ['code' => 'documents.letterhead','module' => 'Documents',    'label' => 'Atur Kop Surat & Penandatangan'],
            ['code' => 'org.manage',          'module' => 'Organization', 'label' => 'Kelola Perusahaan, Cabang & Jabatan'],
            ['code' => 'system.rbac',         'module' => 'System',       'label' => 'Kelola RBAC, Audit & API Token'],
        ];
        foreach ($permissions as $p) {
            if (! $this->db->table('sys_permissions')->where('code', $p['code'])->get()->getRowArray()) {
                $this->db->table('sys_permissions')->insert($p);
            }
        }

        // Map role permissions for non-super-admin roles if empty
        $roleMap = [
            'hr_manager' => ['dashboard.admin', 'hr.employee.view', 'hr.employee.manage', 'attendance.manage', 'leave.approve', 'payroll.view', 'payroll.manage', 'documents.view', 'documents.manage', 'org.manage'],
            'finance_manager' => ['dashboard.admin', 'hr.employee.view', 'payroll.view', 'payroll.approve', 'finance.view', 'finance.manage', 'procurement.view', 'procurement.approve', 'documents.view', 'documents.manage'],
            'operations_manager' => ['dashboard.admin', 'procurement.view', 'procurement.manage', 'procurement.approve', 'assets.view', 'assets.manage', 'attendance.manage', 'documents.view'],
        ];
        foreach ($roleMap as $rCode => $pCodes) {
            $roleRow = $this->db->table('sys_roles')->where('code', $rCode)->get()->getRowArray();
            if ($roleRow && $this->db->table('sys_role_permissions')->where('role_id', $roleRow['id'])->countAllResults() === 0) {
                $permRows = $this->db->table('sys_permissions')->whereIn('code', $pCodes)->get()->getResultArray();
                foreach ($permRows as $pr) {
                    $this->db->table('sys_role_permissions')->insert([
                        'role_id'       => $roleRow['id'],
                        'permission_id' => $pr['id'],
                    ]);
                }
            }
        }

        // Link existing mst_users to sys_user_roles
        $superAdminRole = $this->db->table('sys_roles')->where('code', 'super_admin')->get()->getRowArray();
        $employeeRole   = $this->db->table('sys_roles')->where('code', 'employee')->get()->getRowArray();
        foreach ($this->db->table('mst_users')->get()->getResultArray() as $u) {
            $hasRole = $this->db->table('sys_user_roles')->where('user_id', $u['id'])->countAllResults();
            if ($hasRole === 0) {
                $targetRole = $u['role'] === 'Admin' ? $superAdminRole : $employeeRole;
                if ($targetRole) {
                    $this->db->table('sys_user_roles')->insert([
                        'user_id' => $u['id'],
                        'role_id' => $targetRole['id'],
                    ]);
                }
            }
        }

        // 3. Company + Sync Branches from mst_lokasi_presensi
        if ($this->db->table('org_companies')->countAllResults() === 0) {
            $companyRow = [
                'code'       => 'CMP-01',
                'name'       => 'PT Soraya World IT Consultant',
                'legal_name' => 'PT Soraya World IT Consultant',
                'tax_id'     => '01.234.567.8-901.000',
                'email'      => 'ops@sorayaworld.co.id',
                'phone'      => '0274-555010',
                'address'    => 'Timbulharjo, Sewon, Bantul, DI Yogyakarta',
                'currency'   => 'IDR',
                'created_at' => $now,
                'updated_at' => $now,
            ];
            if ($this->db->fieldExists('header_title', 'org_companies')) {
                $companyRow['header_title']    = 'PT SORAYA WORLD IT CONSULTANT';
                $companyRow['header_subtitle'] = 'Konsultan Teknologi Informasi & Pengembangan Perangkat Lunak';
                $companyRow['city']            = 'Yogyakarta';
                $companyRow['signer_name']     = 'Rendra Wijaya';
                $companyRow['signer_title']    = 'Direktur Utama';
                $companyRow['show_logo']       = 1;
            }
            if ($this->db->fieldExists('director_name', 'org_companies')) {
                $companyRow['director_name']     = 'Rendra Wijaya';
                $companyRow['director_title']    = 'Direktur Utama';
                $companyRow['bank_name']         = 'Bank Mandiri';
                $companyRow['bank_account_no']   = '137-00-1122334-5';
                $companyRow['bank_account_name'] = 'PT Soraya World IT Consultant';
            }
            $this->db->table('org_companies')->insert($companyRow);
        }
        $company = $this->db->table('org_companies')->orderBy('id', 'ASC')->get()->getRowArray();

        if ($this->db->tableExists('org_signers') && $this->db->table('org_signers')->countAllResults() === 0) {
            $this->db->table('org_signers')->insert([
                'name'       => (string) ($company['director_name'] ?? ($company['signer_name'] ?? 'Rendra Wijaya')),
                'title'      => (string) ($company['director_title'] ?? ($company['signer_title'] ?? 'Direktur Utama')),
                'role_scope' => 'all',
                'is_default' => 1,
                'is_active'  => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        if ($this->db->tableExists('mst_lokasi_presensi')) {
            foreach ($this->db->table('mst_lokasi_presensi')->get()->getResultArray() as $loc) {
                if (! $this->db->table('org_branches')->where('id', $loc['id'])->get()->getRowArray()) {
                    $this->db->table('org_branches')->insert([
                        'id'              => $loc['id'],
                        'company_id'      => $company['id'],
                        'code'            => 'BR-' . str_pad((string) $loc['id'], 2, '0', STR_PAD_LEFT),
                        'name'            => $loc['nama_lokasi'],
                        'address'         => $loc['alamat_lokasi'],
                        'is_headquarters' => 1,
                        'is_active'       => 1,
                        'created_at'      => $now,
                        'updated_at'      => $now,
                    ]);
                }
            }
        }

        // 4. Departments & Jabatan
        foreach (['Admin', 'HR Manager', 'Finance Officer', 'Software Engineer', 'Operations Staff'] as $jab) {
            if (! $this->db->table('mst_jabatan')->where('jabatan', $jab)->get()->getRowArray()) {
                $this->db->table('mst_jabatan')->insert(['jabatan' => $jab]);
            }
        }

        $depts = [
            ['code' => 'DEP-001', 'name' => 'Management & General'],
            ['code' => 'DEP-002', 'name' => 'Human Resources'],
            ['code' => 'DEP-003', 'name' => 'Finance & Accounting'],
            ['code' => 'DEP-004', 'name' => 'Engineering & IT'],
            ['code' => 'DEP-005', 'name' => 'Operations & Procurement'],
        ];
        foreach ($depts as $d) {
            if (! $this->db->table('org_departments')->where('code', $d['code'])->get()->getRowArray()) {
                $d['created_at'] = $now;
                $d['updated_at'] = $now;
                $this->db->table('org_departments')->insert($d);
            }
        }

        // 5. Shifts & Leave Types
        if ($this->db->table('hr_shifts')->countAllResults() === 0) {
            $this->db->table('hr_shifts')->insert([
                'code'          => 'SHF-01',
                'name'          => 'Reguler Kantor (09:00 - 17:00)',
                'start_time'    => '09:00:00',
                'end_time'      => '17:00:00',
                'grace_minutes' => 10,
                'is_default'    => 1,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
        }

        $leaveTypes = [
            ['code' => 'ANNUAL',   'name' => 'Cuti Tahunan', 'default_days' => 12, 'is_paid' => 1],
            ['code' => 'SICK',     'name' => 'Cuti Sakit',   'default_days' => 14, 'is_paid' => 1],
            ['code' => 'MARRIAGE', 'name' => 'Cuti Menikah', 'default_days' => 3,  'is_paid' => 1],
        ];
        foreach ($leaveTypes as $lt) {
            if (! $this->db->table('hr_leave_types')->where('code', $lt['code'])->get()->getRowArray()) {
                $lt['created_at'] = $now;
                $lt['updated_at'] = $now;
                $this->db->table('hr_leave_types')->insert($lt);
            }
        }

        (new \Modules\Leave\Services\LeaveBalanceService($this->db))->allocateForYear((int) date('Y'));

        // 6. Payroll Components
        $components = [
            ['code' => 'BASIC', 'name' => 'Gaji Pokok',          'type' => 'earning',   'default_amount' => 6000000],
            ['code' => 'TRANS', 'name' => 'Tunjangan Transport', 'type' => 'earning',   'default_amount' => 500000],
            ['code' => 'MEAL',  'name' => 'Tunjangan Makan',     'type' => 'earning',   'default_amount' => 500000],
            ['code' => 'BPJS',  'name' => 'Potongan BPJS',       'type' => 'deduction', 'default_amount' => 150000],
        ];
        foreach ($components as $c) {
            if (! $this->db->table('pay_components')->where('code', $c['code'])->get()->getRowArray()) {
                $c['is_taxable'] = 1;
                $c['is_active']  = 1;
                $c['created_at'] = $now;
                $this->db->table('pay_components')->insert($c);
            }
        }

        // Seed default BASIC salary for existing employees with no salary setup
        $basicComp = $this->db->table('pay_components')->where('code', 'BASIC')->get()->getRowArray();
        if ($basicComp) {
            foreach ($this->db->table('mst_pegawai')->get()->getResultArray() as $peg) {
                $cnt = $this->db->table('pay_employee_salaries')->where('id_pegawai', $peg['id'])->countAllResults();
                if ($cnt === 0) {
                    $this->db->table('pay_employee_salaries')->insert([
                        'id_pegawai'   => $peg['id'],
                        'component_id' => $basicComp['id'],
                        'amount'       => $basicComp['default_amount'],
                        'created_at'   => $now,
                        'updated_at'   => $now,
                    ]);
                }
            }
        }

        // 7. Indonesian Standard COA
        $accounts = [
            ['code' => '1101', 'name' => 'Kas Utama',              'type' => 'asset',     'normal_balance' => 'debit'],
            ['code' => '1102', 'name' => 'Bank Operasional',       'type' => 'asset',     'normal_balance' => 'debit'],
            ['code' => '1201', 'name' => 'Piutang Usaha (AR)',     'type' => 'asset',     'normal_balance' => 'debit'],
            ['code' => '2101', 'name' => 'Hutang Usaha (AP)',      'type' => 'liability', 'normal_balance' => 'credit'],
            ['code' => '3101', 'name' => 'Modal Disetor',          'type' => 'equity',    'normal_balance' => 'credit'],
            ['code' => '4101', 'name' => 'Pendapatan Jasa / Usaha','type' => 'revenue',   'normal_balance' => 'credit'],
            ['code' => '5101', 'name' => 'Beban Gaji & Tunjangan', 'type' => 'expense',   'normal_balance' => 'debit'],
            ['code' => '5201', 'name' => 'Beban Operasional Umum', 'type' => 'expense',   'normal_balance' => 'debit'],
        ];
        foreach ($accounts as $acc) {
            if (! $this->db->table('fin_accounts')->where('code', $acc['code'])->get()->getRowArray()) {
                $acc['is_active']  = 1;
                $acc['created_at'] = $now;
                $this->db->table('fin_accounts')->insert($acc);
            }
        }

        // 8. Formal Document Templates
        if (class_exists(\Modules\Documents\Services\DocumentTemplateService::class)) {
            \Modules\Documents\Services\DocumentTemplateService::seedDefaults($this->db);
        }
    }
}
