<?php

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class ErpFeatureTest extends CIUnitTestCase
{
    use DatabaseTestTrait;
    use FeatureTestTrait;

    protected $migrate     = true;
    protected $migrateOnce = false;
    protected $refresh     = true;
    protected $namespace   = 'App';

    protected function setUp(): void
    {
        parent::setUp();
        $seeder = \Config\Database::seeder();
        $seeder->setSilent(true);
        $seeder->call('App\Database\Seeds\UsersSeeder');
        $seeder->call('App\Database\Seeds\ErpSeeder');
    }

    public function testGuestIsRedirectedToLoginFromProtectedAdminRoute(): void
    {
        $result = $this->get('admin/home');
        $result->assertRedirectTo(base_url('login'));
    }

    public function testLoginPageRendersFlatModernForm(): void
    {
        $result = $this->get('login');
        $result->assertOK();
        $result->assertSee('Masuk ke Akun');
        $result->assertSee('erp-tokens.css');
    }

    public function testAuthenticatedAdminCanAccessAllErpModules(): void
    {
        $session = [
            'logged_in'  => true,
            'user_id'    => 1,
            'id_pegawai' => 1,
            'username'   => 'adminjoe',
            'nama'       => 'John Doe',
            'role_id'    => 'Admin',
        ];

        $routes = [
            'admin/home',
            'admin/data_pegawai',
            'admin/data_pegawai/detail/1',
            'admin/jabatan',
            'admin/shifts',
            'admin/rekap_harian',
            'admin/rekap_bulanan',
            'admin/ketidakhadiran',
            'admin/overtimes',
            'admin/payroll',
            'admin/reimbursements',
            'admin/finance/journals',
            'admin/finance/invoices',
            'admin/procurement',
            'admin/assets',
            'admin/lokasi_presensi',
            'admin/organization/company',
            'admin/system/roles',
            'admin/api/tokens',
            'admin/api/pegawai',
        ];

        foreach ($routes as $route) {
            $res = $this->withSession($session)->get($route);
            $res->assertOK();
        }
    }

    public function testEmployeeCannotAccessAdminRoutesAndCanAccessSelfService(): void
    {
        $session = [
            'logged_in'  => true,
            'user_id'    => 99,
            'id_pegawai' => 1,
            'username'   => 'staff1',
            'nama'       => 'Staff Biasa',
            'role_id'    => 'Pegawai',
        ];

        $this->withSession($session)->get('home')->assertOK();
        $this->withSession($session)->get('rekap_presensi')->assertOK();
        $this->withSession($session)->get('ketidakhadiran')->assertOK();
        $this->withSession($session)->get('my/payslips')->assertOK();
        $this->withSession($session)->get('my/reimbursements')->assertOK();
        $this->withSession($session)->get('profile')->assertOK();
        $this->withSession($session)->get('my/profile')->assertOK();
        $this->withSession($session)->get('my/profile/edit')->assertOK();

        $res = $this->withSession($session)->get('admin/finance/journals');
        $res->assertRedirectTo(base_url('home'));
    }

    public function testHrManagerGets403OnFinanceRouteBut200OnPayroll(): void
    {
        $this->db->table('mst_users')->insert([
            'id_pegawai' => 1,
            'username'   => 'hrmanager',
            'password'   => password_hash('secret123', PASSWORD_DEFAULT),
            'status'     => 'Aktif',
            'role'       => 'HR',
        ]);
        $uid = (int) $this->db->insertID();
        $hrRole = $this->db->table('sys_roles')->where('code', 'hr_manager')->get()->getRowArray();
        $this->db->table('sys_user_roles')->insert([
            'user_id' => $uid,
            'role_id' => $hrRole['id'],
        ]);

        $session = [
            'logged_in'  => true,
            'user_id'    => $uid,
            'id_pegawai' => 1,
            'username'   => 'hrmanager',
            'nama'       => 'HR Manager',
            'role_id'    => 'HR',
        ];

        erp_permission()->resetCache();
        $this->withSession($session)->get('admin/payroll')->assertOK();

        erp_permission()->resetCache();
        $forbidden = $this->withSession($session)->get('admin/finance/journals');
        $forbidden->assertStatus(403);
    }

    public function testEndToEndPayrollRunPostsFinanceJournalWhenPaid(): void
    {
        $session = [
            'logged_in'  => true,
            'user_id'    => 1,
            'id_pegawai' => 1,
            'username'   => 'adminjoe',
            'nama'       => 'John Doe',
            'role_id'    => 'Admin',
        ];

        $gen = $this->withSession($session)->post('admin/payroll/generate', [
            csrf_token()   => csrf_hash(),
            'period_month' => 12,
            'period_year'  => 2026,
            'notes'        => 'Test Payroll',
        ]);
        $gen->assertRedirect();

        $run = $this->db->table('pay_runs')->orderBy('id', 'DESC')->get()->getRowArray();
        $this->assertNotNull($run);
        $this->assertSame('draft', $run['status']);

        $pay = $this->withSession($session)->post('admin/payroll/status/' . $run['id'] . '/paid', [
            csrf_token() => csrf_hash(),
        ]);
        $pay->assertRedirect();

        $updatedRun = $this->db->table('pay_runs')->where('id', $run['id'])->get()->getRowArray();
        $this->assertSame('paid', $updatedRun['status']);

        $journal = $this->db->table('fin_journals')
            ->where('reference_type', 'payroll')
            ->where('reference_id', $run['id'])
            ->get()
            ->getRowArray();
        $this->assertNotNull($journal);
        $this->assertEquals((float) $updatedRun['total_net'], (float) $journal['total_debit']);
    }

    public function testLegacySessionWithoutUserIdRetainsAdminMenusAndAdminRootRedirects(): void
    {
        $legacySession = [
            'logged_in'  => true,
            'id_pegawai' => 1,
            'username'   => 'adminjoe',
            'nama'       => 'John Doe',
            'role_id'    => 'Admin',
        ];

        erp_permission()->resetCache();
        $res = $this->withSession($legacySession)->get('admin/home');
        $res->assertOK();
        $res->assertSee('Dashboard Admin');
        $res->assertSee('Payroll Run');
        $res->assertSee('Akun &amp; Jurnal');

        $rootRedirect = $this->withSession($legacySession)->get('admin');
        $rootRedirect->assertRedirectTo(base_url('admin/home'));
    }

    public function testBranchAndCompanyFormsExposeLogoUploadAndSyncsLogo(): void
    {
        $session = [
            'logged_in'  => true,
            'user_id'    => 1,
            'id_pegawai' => 1,
            'username'   => 'adminjoe',
            'nama'       => 'John Doe',
            'role_id'    => 'Admin',
        ];

        $branchForm = $this->withSession($session)->get('admin/lokasi_presensi/form/1');
        $branchForm->assertOK();
        $this->assertStringContainsString('enctype="multipart/form-data"', $branchForm->getBody());
        $this->assertStringContainsString('name="logo"', $branchForm->getBody());

        $companyForm = $this->withSession($session)->get('admin/organization/company');
        $companyForm->assertOK();
        $this->assertStringContainsString('enctype="multipart/form-data"', $companyForm->getBody());
        $this->assertStringContainsString('name="logo"', $companyForm->getBody());

        // Verify FileUploadService cleans up when removing logo
        $tmpDir = FCPATH . 'uploads/logos';
        if (! is_dir($tmpDir)) {
            mkdir($tmpDir, 0755, true);
        }
        $dummy = 'test_logo_' . uniqid() . '.png';
        file_put_contents($tmpDir . DIRECTORY_SEPARATOR . $dummy, 'pngdata');
        $this->assertFileExists($tmpDir . DIRECTORY_SEPARATOR . $dummy);

        $result = \App\Core\FileUploadService::handleLogoUpload(null, $dummy, true);
        $this->assertSame('', $result);
        $this->assertFileDoesNotExist($tmpDir . DIRECTORY_SEPARATOR . $dummy);
    }

    public function testApiV2SummaryRequiresValidBearerToken(): void
    {
        $unauth = $this->get('api/v2/summary');
        $unauth->assertStatus(401);

        $plain = 'test_erp_token_12345';
        $this->db->table('sys_api_tokens')->insert([
            'user_id'      => 1,
            'name'         => 'Test Token',
            'token_prefix' => 'test_erp_',
            'token_hash'   => hash('sha256', $plain),
            'created_at'   => date('Y-m-d H:i:s'),
        ]);

        $auth = $this->withHeaders(['Authorization' => 'Bearer ' . $plain])->get('api/v2/summary');
        $auth->assertOK();
        $auth->assertJSONFragment(['status' => 'ok']);
    }
}
