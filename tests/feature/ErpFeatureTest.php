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
            'admin/documents',
            'admin/documents/form',
            'admin/documents/templates',
            'admin/documents/letterhead',
            'admin/rekap_harian/form',
            'admin/ketidakhadiran/form',
            'admin/departments/form',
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

    public function testPresensiMasukUsesDatabaseGeofenceIgnoringTamperedPostCoordinates(): void
    {
        $session = [
            'logged_in'  => true,
            'user_id'    => 99,
            'id_pegawai' => 1,
            'username'   => 'staff1',
            'nama'       => 'Staff Biasa',
            'role_id'    => 'Pegawai',
        ];

        // Enroll dummy face profile so geofence test reaches camera screen
        $faceVec = array_fill(0, 128, 0.15);
        \App\Core\FaceVerificationService::saveProfile(1, 'Test Face', $faceVec, '', 1, $this->db);

        // Even if POST attempts to spoof latitude_kantor/longitude_kantor/radius, DB office coordinates prevail
        $spoofed = $this->withSession($session)->post('presensi_masuk', [
            csrf_token()        => csrf_hash(),
            'lokasi_presensi'   => 1,
            'latitude_kantor'   => '-6.200000',
            'longitude_kantor'  => '106.816666',
            'radius'            => 500000,
            'latitude_pegawai'  => '-6.200000',
            'longitude_pegawai' => '106.816666',
            'gps_accuracy'      => '2400',
        ]);
        $spoofed->assertRedirectTo(base_url('home'));
        $this->assertStringContainsString('2,400 m', (string) session()->getFlashdata('error'));

        $valid = $this->withSession($session)->post('presensi_masuk', [
            csrf_token()        => csrf_hash(),
            'lokasi_presensi'   => 1,
            'latitude_pegawai'  => '-7.874900',
            'longitude_pegawai' => '110.359700',
            'gps_accuracy'      => '18',
        ]);
        $valid->assertOK();
        $valid->assertSee('Verifikasi Wajah');
        $this->assertSame(18, session()->get('presensi_geofence_in')['accuracy'] ?? null);
    }

    public function testLokasiPresensiSaveRejectsInvalidCoordinates(): void
    {
        $session = [
            'logged_in'  => true,
            'user_id'    => 1,
            'id_pegawai' => 1,
            'username'   => 'adminjoe',
            'nama'       => 'John Doe',
            'role_id'    => 'Admin',
        ];

        $beforeCount = $this->db->table('mst_lokasi_presensi')->countAllResults();

        $res = $this->withSession($session)->post('admin/lokasi_presensi/save', [
            csrf_token()    => csrf_hash(),
            'nama_lokasi'   => 'Cabang Invalid',
            'alamat_lokasi' => 'Jl. Test',
            'tipe_lokasi'   => 'Cabang',
            'latitude'      => '999.123',
            'longitude'     => '110.359690',
            'radius'        => '100',
            'zona_waktu'    => 'WIB',
            'jam_masuk'     => '08:00',
            'jam_pulang'    => '17:00',
        ]);
        $res->assertRedirect();
        $this->assertSame($beforeCount, $this->db->table('mst_lokasi_presensi')->countAllResults());
    }

    public function testEmployeeSelfServiceCorrectionApprovalUpdatesPresensi(): void
    {
        $empSession = [
            'logged_in'  => true,
            'user_id'    => 99,
            'id_pegawai' => 1,
            'username'   => 'staff1',
            'nama'       => 'Staff Biasa',
            'role_id'    => 'Pegawai',
        ];
        $adminSession = [
            'logged_in'  => true,
            'user_id'    => 1,
            'id_pegawai' => 1,
            'username'   => 'adminjoe',
            'nama'       => 'John Doe',
            'role_id'    => 'Admin',
        ];

        $this->withSession($empSession)->get('my/corrections')->assertOK();

        $post = $this->withSession($empSession)->post('my/corrections/save', [
            csrf_token()      => csrf_hash(),
            'correction_type' => 'missed_in',
            'work_date'       => '2026-12-10',
            'requested_in'    => '08:50',
            'requested_out'   => '17:05',
            'reason'          => 'Datang awal tapi GPS bermasalah',
        ]);
        $post->assertRedirectTo(base_url('my/corrections'));

        $corr = $this->db->table('hr_attendance_corrections')->orderBy('id', 'DESC')->get()->getRowArray();
        $this->assertNotNull($corr);
        $this->assertSame('pending', $corr['status']);
        $this->assertSame('missed_in', $corr['correction_type']);

        erp_permission()->resetCache();
        $approve = $this->withSession($adminSession)->post('admin/corrections/status/' . $corr['id'] . '/approved', [
            csrf_token() => csrf_hash(),
        ]);
        $approve->assertRedirect();

        $pres = $this->db->table('dat_presensi')
            ->where('id_pegawai', 1)
            ->where('tanggal_masuk', '2026-12-10')
            ->get()
            ->getRowArray();
        $this->assertNotNull($pres);
        $this->assertSame('08:50:00', $pres['jam_masuk']);
        $this->assertSame('2026-12-10', $pres['tanggal_keluar']);
    }

    public function testRekapHarianShowsMissingCheckinsAndPreventsDuplicateSave(): void
    {
        $adminSession = [
            'logged_in'  => true,
            'user_id'    => 1,
            'id_pegawai' => 1,
            'username'   => 'adminjoe',
            'nama'       => 'John Doe',
            'role_id'    => 'Admin',
        ];

        $list = $this->withSession($adminSession)->get('admin/rekap_harian?tanggal=2026-12-10');
        $list->assertOK();
        $list->assertSee('Belum Check-in pada');

        $first = $this->withSession($adminSession)->post('admin/rekap_harian/save', [
            csrf_token()      => csrf_hash(),
            'id_pegawai'      => 1,
            'lokasi_presensi' => 1,
            'tanggal_masuk'   => '2026-12-10',
            'jam_masuk'       => '08:55:00',
        ]);
        $first->assertRedirect();

        $dup = $this->withSession($adminSession)->post('admin/rekap_harian/save', [
            csrf_token()      => csrf_hash(),
            'id_pegawai'      => 1,
            'lokasi_presensi' => 1,
            'tanggal_masuk'   => '2026-12-10',
            'jam_masuk'       => '09:10:00',
        ]);
        $dup->assertRedirect();

        $cnt = $this->db->table('dat_presensi')
            ->where('id_pegawai', 1)
            ->where('tanggal_masuk', '2026-12-10')
            ->countAllResults();
        $this->assertSame(1, $cnt);
    }

    public function testMandatoryFaceEnrollmentVerificationAndLivenessFlow(): void
    {
        $empSession = [
            'logged_in'  => true,
            'user_id'    => 99,
            'id_pegawai' => 1,
            'username'   => 'staff1',
            'nama'       => 'Staff Biasa',
            'role_id'    => 'Pegawai',
        ];

        // 1. Without enrolled face profile, presensi_masuk redirects to my/face
        $noFace = $this->withSession($empSession)->post('presensi_masuk', [
            csrf_token()        => csrf_hash(),
            'lokasi_presensi'   => 1,
            'latitude_pegawai'  => '-7.874900',
            'longitude_pegawai' => '110.359700',
        ]);
        $noFace->assertRedirectTo(base_url('my/face'));

        // 2. Employee enrolls first face profile
        $this->withSession($empSession)->get('my/face')->assertOK();
        $enrolledVec = array_fill(0, 128, 0.2);
        $enrollRes   = $this->withSession($empSession)->post('my/face/save', [
            csrf_token()      => csrf_hash(),
            'descriptor_json' => json_encode($enrolledVec),
        ]);
        $enrollRes->assertRedirectTo(base_url('home'));
        $this->assertSame(1, $this->db->table('hr_face_profiles')->where('id_pegawai', 1)->countAllResults());

        // 3. Presensi_masuk passes geofence and sets geofence session
        $step1 = $this->withSession($empSession)->post('presensi_masuk', [
            csrf_token()        => csrf_hash(),
            'lokasi_presensi'   => 1,
            'latitude_pegawai'  => '-7.874900',
            'longitude_pegawai' => '110.359700',
        ]);
        $step1->assertOK();
        $geofence = session()->get('presensi_geofence_in');
        $this->assertIsArray($geofence);

        // Create a valid PNG image > 1000 bytes in pure PHP (no GD dependency)
        $width   = 64;
        $height  = 64;
        $rawScan = '';
        for ($y = 0; $y < $height; $y++) {
            $rawScan .= "\x00" . str_repeat("\x1d\x4e\xd8", $width);
        }
        $pngChunk = static function (string $type, string $data): string {
            return pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));
        };
        $ihdr     = pack('NNCCCCC', $width, $height, 8, 2, 0, 0, 0);
        $idat     = gzcompress($rawScan);
        $pngBytes = "\x89PNG\r\n\x1a\n"
            . $pngChunk('IHDR', $ihdr)
            . $pngChunk('IDAT', $idat)
            . $pngChunk('tEXt', "Comment\x00" . str_repeat('FaceTest', 150))
            . $pngChunk('IEND', '');
        $dataUri = 'data:image/png;base64,' . base64_encode($pngBytes);

        // 4. Empty photo rejected (422)
        $emptyPhoto = $this->withSession(array_merge($empSession, ['presensi_geofence_in' => $geofence]))
            ->post('presensi_masuk_aksi', [
                csrf_token()      => csrf_hash(),
                'lokasi_presensi' => 1,
                'foto_masuk'      => '',
                'face_descriptor' => json_encode($enrolledVec),
                'liveness_passed' => '1',
            ]);
        $emptyPhoto->assertStatus(422);

        // 5. Missing liveness rejected (422)
        $noLive = $this->withSession(array_merge($empSession, ['presensi_geofence_in' => $geofence]))
            ->post('presensi_masuk_aksi', [
                csrf_token()      => csrf_hash(),
                'lokasi_presensi' => 1,
                'foto_masuk'      => $dataUri,
                'face_descriptor' => json_encode($enrolledVec),
                'liveness_passed' => '0',
            ]);
        $noLive->assertStatus(422);

        // 6. Wrong face descriptor rejected (422)
        $wrongFace = $this->withSession(array_merge($empSession, ['presensi_geofence_in' => $geofence]))
            ->post('presensi_masuk_aksi', [
                csrf_token()      => csrf_hash(),
                'lokasi_presensi' => 1,
                'foto_masuk'      => $dataUri,
                'face_descriptor' => json_encode(array_fill(0, 128, 0.95)),
                'liveness_passed' => '1',
            ]);
        $wrongFace->assertStatus(422);

        // 7. Valid photo + matching face + liveness succeeds
        $ok = $this->withSession(array_merge($empSession, ['presensi_geofence_in' => $geofence]))
            ->post('presensi_masuk_aksi', [
                csrf_token()      => csrf_hash(),
                'lokasi_presensi' => 1,
                'foto_masuk'      => $dataUri,
                'face_descriptor' => json_encode(array_fill(0, 128, 0.21)),
                'liveness_passed' => '1',
                'catatan_masuk'   => 'Test biometric check-in',
            ]);
        $ok->assertOK();
        $ok->assertJSONFragment(['ok' => true]);

        $savedRow = $this->db->table('dat_presensi')->orderBy('id', 'DESC')->get()->getRowArray();
        $this->assertSame(1, (int) $savedRow['face_verified']);
        $this->assertSame(1, (int) $savedRow['liveness_passed']);
        $this->assertNotEmpty($savedRow['foto_masuk']);

        // Clean up uploaded test file
        $uploadedFile = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . basename((string) $savedRow['foto_masuk']);
        if (is_file($uploadedFile)) {
            unlink($uploadedFile);
        }
    }

    public function testDocumentsGeneratorLetterheadAndRbacPermissions(): void
    {
        $adminSession = [
            'logged_in'  => true,
            'user_id'    => 1,
            'id_pegawai' => 1,
            'username'   => 'adminjoe',
            'nama'       => 'John Doe',
            'role_id'    => 'Admin',
        ];

        // 1. Create custom role with only documents.view + documents.manage
        $docPerms = $this->db->table('sys_permissions')
            ->whereIn('code', ['documents.view', 'documents.manage'])
            ->get()
            ->getResultArray();
        $permIds = array_column($docPerms, 'id');
        $this->assertCount(2, $permIds);

        erp_permission()->resetCache();
        $createRole = $this->withSession($adminSession)->post('admin/system/roles/create', [
            csrf_token()     => csrf_hash(),
            'name'           => 'Legal Dokumen',
            'code'           => 'legal_admin',
            'description'    => 'Kelola MoU dan dokumen resmi',
            'permission_ids' => $permIds,
        ]);
        $createRole->assertRedirectTo(base_url('admin/system/roles'));

        $legalRole = $this->db->table('sys_roles')->where('code', 'legal_admin')->get()->getRowArray();
        $this->assertNotNull($legalRole);

        $this->db->table('mst_users')->insert([
            'id_pegawai' => 1,
            'username'   => 'legal1',
            'password'   => password_hash('secret123', PASSWORD_DEFAULT),
            'status'     => 'Aktif',
            'role'       => 'Legal',
        ]);
        $legalUid = (int) $this->db->insertID();
        $this->db->table('sys_user_roles')->insert(['user_id' => $legalUid, 'role_id' => $legalRole['id']]);

        $legalSession = [
            'logged_in'  => true,
            'user_id'    => $legalUid,
            'id_pegawai' => 1,
            'username'   => 'legal1',
            'nama'       => 'Legal Staff',
            'role_id'    => 'Legal',
        ];

        erp_permission()->resetCache();
        $this->withSession($legalSession)->get('admin/documents')->assertOK();
        $this->withSession($legalSession)->get('admin/documents/form')->assertOK();

        erp_permission()->resetCache();
        $this->withSession($legalSession)->get('admin/documents/letterhead')->assertStatus(403);
        $this->withSession($legalSession)->get('admin/finance/invoices')->assertStatus(403);

        // 2. Super Admin updates letterhead and generates an MoU + prints formal Invoice
        erp_permission()->resetCache();
        $lhSave = $this->withSession($adminSession)->post('admin/documents/letterhead/save', [
            csrf_token()      => csrf_hash(),
            'header_title'    => 'PT SORAYA DIGITAL INDONESIA',
            'header_subtitle' => 'Enterprise Software & Consulting',
            'legal_name'      => 'PT Soraya Digital Indonesia',
            'tax_id'          => '09.876.543.2-100.000',
            'email'           => 'legal@soraya.id',
            'phone'           => '0274-999888',
            'website'         => 'https://soraya.id',
            'address'         => 'Jl. Kaliurang KM 7, Sleman',
            'city'            => 'Sleman',
            'signer_name'     => 'John Doe',
            'signer_title'    => 'Direktur Utama',
            'show_logo'       => '1',
        ]);
        $lhSave->assertRedirectTo(base_url('admin/documents/letterhead'));

        $this->db->table('fin_partners')->insert([
            'code'         => 'PTN-0001',
            'name'         => 'PT Mitra Nusantara',
            'partner_type' => 'client',
            'email'        => 'halo@mitra.co.id',
            'phone'        => '021-555123',
            'address'      => 'Jl. Sudirman No. 10, Jakarta',
            'tax_id'       => '02.111.222.3-400.000',
            'created_at'   => date('Y-m-d H:i:s'),
        ]);
        $partnerId = (int) $this->db->insertID();

        $mouTpl = $this->db->table('doc_templates')->where('code', 'MOU-STD')->get()->getRowArray();
        $this->assertNotNull($mouTpl);

        $saveDoc = $this->withSession($adminSession)->post('admin/documents/save', [
            csrf_token()   => csrf_hash(),
            'template_id'  => $mouTpl['id'],
            'partner_id'   => $partnerId,
            'issue_date'   => '2026-12-11',
            'status'       => 'final',
        ]);
        $saveDoc->assertRedirect();

        $docRow = $this->db->table('doc_documents')->orderBy('id', 'DESC')->get()->getRowArray();
        $this->assertNotNull($docRow);
        $this->assertStringStartsWith('MOU/202612/', $docRow['doc_number']);

        $printMou = $this->withSession($adminSession)->get('admin/documents/print/' . $docRow['id']);
        $printMou->assertOK();
        $printMou->assertSee('PT SORAYA DIGITAL INDONESIA');
        $printMou->assertSee('PT Mitra Nusantara');
        $printMou->assertSee('PIHAK PERTAMA');

        // 3. Formal Invoice Print uses letterhead
        $this->withSession($adminSession)->post('admin/finance/invoices/save', [
            csrf_token()   => csrf_hash(),
            'partner_id'   => $partnerId,
            'issue_date'   => '2026-12-11',
            'total_amount' => 5000000,
            'notes'        => 'Termin 1 Proyek ERP',
        ])->assertRedirect();

        $inv = $this->db->table('fin_invoices')->orderBy('id', 'DESC')->get()->getRowArray();
        $printInv = $this->withSession($adminSession)->get('admin/finance/invoices/print/' . $inv['id']);
        $printInv->assertOK();
        $printInv->assertSee('INVOICE PENJUALAN');
        $printInv->assertSee('PT SORAYA DIGITAL INDONESIA');
        $printInv->assertSee('PT Mitra Nusantara');

        // 4. Custom Template with Dynamic Fields Schema + F4 Paper Format
        $this->withSession($adminSession)->post('admin/documents/templates/save', [
            csrf_token()     => csrf_hash(),
            'code'           => 'TPL-F4',
            'name'           => 'Surat Tugas F4',
            'category'       => 'custom',
            'number_prefix'  => 'STG/',
            'default_title'  => 'SURAT TUGAS RESMI',
            'paper_size'     => 'F4',
            'font_family'    => 'serif',
            'signature_mode' => 'single',
            'schema_label'   => ['Kota Tujuan'],
            'schema_key'     => ['kota_tujuan'],
            'schema_type'    => ['text'],
            'schema_default' => ['Jakarta'],
            'body_html'      => '<p>Menugaskan {{partner_name}} ke kota <strong>{{kota_tujuan}}</strong>.</p>',
        ])->assertRedirectTo(base_url('admin/documents/templates'));

        $customTpl = $this->db->table('doc_templates')->where('code', 'TPL-F4')->get()->getRowArray();
        $this->assertNotNull($customTpl);
        $this->assertSame('F4', $customTpl['paper_size']);

        $this->withSession($adminSession)->post('admin/documents/save', [
            csrf_token()    => csrf_hash(),
            'template_id'   => $customTpl['id'],
            'pegawai_id'    => 1,
            'issue_date'    => '2026-12-11',
            'custom_fields' => ['kota_tujuan' => 'Surabaya'],
        ])->assertRedirect();

        $stgDoc = $this->db->table('doc_documents')->orderBy('id', 'DESC')->get()->getRowArray();
        $this->assertSame('F4', $stgDoc['paper_size']);
        $this->assertStringStartsWith('STG/202612/', $stgDoc['doc_number']);

        $printStg = $this->withSession($adminSession)->get('admin/documents/print/' . $stgDoc['id']);
        $printStg->assertOK();
        $printStg->assertSee('erp-paper-sheet--F4');
        $printStg->assertSee('215mm 330mm');
        $printStg->assertSee('Surabaya');

        // 4. Flexible Kop Surat modes (text_center & image) apply to Document & Invoice prints
        $centerSave = $this->withSession($adminSession)->post('admin/documents/letterhead/save', [
            csrf_token()      => csrf_hash(),
            'letterhead_mode' => 'text_center',
            'header_title'    => 'PT SORAYA DIGITAL INDONESIA',
            'header_subtitle' => 'Enterprise Software & Consulting',
            'city'            => 'Sleman',
            'show_logo'       => '1',
        ]);
        $centerSave->assertRedirectTo(base_url('admin/documents/letterhead'));

        $printDocCenter = $this->withSession($adminSession)->get('admin/documents/print/' . $stgDoc['id']);
        $printDocCenter->assertOK();
        $printDocCenter->assertSee('erp-letterhead text-center');

        $printInvCenter = $this->withSession($adminSession)->get('admin/finance/invoices/print/' . $inv['id']);
        $printInvCenter->assertOK();
        $printInvCenter->assertSee('erp-letterhead text-center');

        $imageSave = $this->withSession($adminSession)->post('admin/documents/letterhead/save', [
            csrf_token()              => csrf_hash(),
            'letterhead_mode'         => 'image',
            'letterhead_image_height' => '140',
            'header_title'            => 'PT SORAYA DIGITAL INDONESIA',
            'city'                    => 'Sleman',
            'show_logo'               => '1',
        ]);
        $imageSave->assertRedirectTo(base_url('admin/documents/letterhead'));

        $company = $this->db->table('org_companies')->orderBy('id', 'ASC')->get()->getRowArray();
        $this->db->table('org_companies')
            ->where('id', $company['id'])
            ->update(['letterhead_image' => 'kop_banner_test.png']);

        $printDocImg = $this->withSession($adminSession)->get('admin/documents/print/' . $stgDoc['id']);
        $printDocImg->assertOK();
        $printDocImg->assertSee('alt="Kop Surat"');
        $printDocImg->assertSee('max-height: 140px');

        $printInvImg = $this->withSession($adminSession)->get('admin/finance/invoices/print/' . $inv['id']);
        $printInvImg->assertOK();
        $printInvImg->assertSee('alt="Kop Surat"');
        $printInvImg->assertSee('max-height: 140px');
    }

    public function testDirectorsSignersAntiSlopDocumentsAndInvoiceBankInfo(): void
    {
        $adminSession = [
            'user_id'   => 1,
            'username'  => 'admin',
            'role_id'   => 1,
            'role_name' => 'admin',
            'role'      => 'admin',
            'logged_in' => true,
        ];

        // 1. Save Company Profile with Director, Legalities (NIB/Deed), and Official Bank Account
        $saveCompany = $this->withSession($adminSession)->post('admin/organization/company/save', [
            csrf_token()        => csrf_hash(),
            'code'              => 'CMP-01',
            'name'              => 'PT Soraya World IT Consultant',
            'legal_name'        => 'PT Soraya World IT Consultant',
            'tax_id'            => '01.234.567.8-901.000',
            'nib'               => '9120101234567',
            'deed_number'       => 'Akta No. 18 Tgl 14 Mei 2021',
            'email'             => 'legal@soraya.id',
            'phone'             => '0274-555010',
            'city'              => 'Yogyakarta',
            'address'           => 'Jl. Kaliurang KM 7, Sleman',
            'currency'          => 'IDR',
            'director_name'     => 'Rendra Wijaya, S.T.',
            'director_title'    => 'Direktur Utama',
            'bank_name'         => 'Bank Mandiri',
            'bank_account_no'   => '137-00-9876543-2',
            'bank_account_name' => 'PT Soraya World IT Consultant',
        ]);
        $saveCompany->assertRedirectTo(base_url('admin/organization/company'));

        $companyView = $this->withSession($adminSession)->get('admin/organization/company');
        $companyView->assertOK();
        $companyView->assertSee('Rendra Wijaya, S.T.');
        $companyView->assertSee('9120101234567');

        // 2. Add scoped Finance & HR signers
        $this->withSession($adminSession)->post('admin/organization/signers/save', [
            csrf_token()  => csrf_hash(),
            'name'        => 'Ratna Kumala, S.E.',
            'title'       => 'Finance Manager',
            'identity_no' => 'FIN-002',
            'role_scope'  => 'finance',
        ])->assertRedirectTo(base_url('admin/organization/company'));

        $this->withSession($adminSession)->post('admin/organization/signers/save', [
            csrf_token()  => csrf_hash(),
            'name'        => 'Hendra Saputra, S.Psi.',
            'title'       => 'HR Manager',
            'identity_no' => 'HR-003',
            'role_scope'  => 'hr',
        ])->assertRedirectTo(base_url('admin/organization/company'));

        // 3. Partner with explicit PIC Director + Invoice Print with Bank Info & Finance Signer
        $this->withSession($adminSession)->post('admin/finance/partners/save', [
            csrf_token()   => csrf_hash(),
            'name'         => 'PT Karya Cipta Nusantara',
            'partner_type' => 'client',
            'pic_name'     => 'Budi Santoso',
            'pic_title'    => 'Direktur Utama',
            'email'        => 'budi@karyacipta.co.id',
            'phone'        => '021-777888',
            'address'      => 'Jl. Jend. Sudirman Kav. 52, Jakarta',
            'tax_id'       => '03.456.789.0-111.000',
        ])->assertRedirectTo(base_url('admin/finance/invoices'));

        $partner = $this->db->table('fin_partners')->where('name', 'PT Karya Cipta Nusantara')->get()->getRowArray();
        $this->assertNotNull($partner);
        $this->assertSame('Budi Santoso', $partner['pic_name']);

        $this->withSession($adminSession)->post('admin/finance/invoices/save', [
            csrf_token()   => csrf_hash(),
            'partner_id'   => $partner['id'],
            'issue_date'   => '2026-12-11',
            'total_amount' => 12500000,
            'notes'        => 'Termin Pelunasan Implementasi Sistem',
        ])->assertRedirect();

        $inv = $this->db->table('fin_invoices')->orderBy('id', 'DESC')->get()->getRowArray();
        $printInv = $this->withSession($adminSession)->get('admin/finance/invoices/print/' . $inv['id']);
        $printInv->assertOK();
        $printInv->assertSee('Ratna Kumala, S.E.');
        $printInv->assertSee('Finance Manager');
        $printInv->assertSee('Bank Mandiri');
        $printInv->assertSee('137-00-9876543-2');
        $printInv->assertSee('Up. Budi Santoso');

        // 4. Anti-slop MoU rendering (no em-dash, proper Indonesian day-date, named Pihak Kedua PIC, Materai)
        \Modules\Documents\Services\DocumentTemplateService::syncDefaultSchemas($this->db);
        $mouTpl = $this->db->table('doc_templates')->where('code', 'MOU-STD')->get()->getRowArray();
        $this->assertNotNull($mouTpl);

        $this->withSession($adminSession)->post('admin/documents/save', [
            csrf_token()   => csrf_hash(),
            'template_id'  => $mouTpl['id'],
            'partner_id'   => $partner['id'],
            'issue_date'   => '2026-12-11',
            'signer_name'  => 'Rendra Wijaya, S.T.',
            'signer_title' => 'Direktur Utama',
            'show_materai' => '1',
            'status'       => 'final',
        ])->assertRedirect();

        $mouDoc = $this->db->table('doc_documents')->orderBy('id', 'DESC')->get()->getRowArray();
        $this->assertSame('Budi Santoso', $mouDoc['party_two_rep_name']);

        $printMou = $this->withSession($adminSession)->get('admin/documents/print/' . $mouDoc['id']);
        $printMou->assertOK();
        $printMou->assertSee('Jumat, tanggal 11 Desember 2026 (11-12-2026)');
        $printMou->assertSee('MAKSUD DAN TUJUAN');
        $printMou->assertSee('Rendra Wijaya, S.T.');
        $printMou->assertSee('Budi Santoso');
        $printMou->assertSee('Meterai');
        $printMou->assertDontSee('Pasal 1 —');
        $printMou->assertDontSee('______________________');
        $printMou->assertDontSee('John Doe');

        // 5. HR Letter uses clean key-value table instead of web bullet list
        $skkTpl = $this->db->table('doc_templates')->where('code', 'SKK-HR')->get()->getRowArray();
        $this->assertNotNull($skkTpl);

        $this->withSession($adminSession)->post('admin/documents/save', [
            csrf_token()   => csrf_hash(),
            'template_id'  => $skkTpl['id'],
            'pegawai_id'   => 1,
            'issue_date'   => '2026-12-11',
            'signer_name'  => 'Hendra Saputra, S.Psi.',
            'signer_title' => 'HR Manager',
            'status'       => 'final',
        ])->assertRedirect();

        $skkDoc   = $this->db->table('doc_documents')->orderBy('id', 'DESC')->get()->getRowArray();
        $printSkk = $this->withSession($adminSession)->get('admin/documents/print/' . $skkDoc['id']);
        $printSkk->assertOK();
        $printSkk->assertSee('erp-doc-kv-table');
        $printSkk->assertSee('Hendra Saputra, S.Psi.');
    }

    public function testPayrollEditableSalariesComponentsDraftRunsAndEmployeeBank(): void
    {
        $adminSession = [
            'user_id'   => 1,
            'username'  => 'admin',
            'role_id'   => 1,
            'role_name' => 'admin',
            'role'      => 'admin',
            'logged_in' => true,
        ];

        // 1. Update default late penalty setting
        $this->withSession($adminSession)->post('admin/payroll/settings/save', [
            csrf_token()           => csrf_hash(),
            'payroll_late_penalty' => 15000,
        ])->assertRedirectTo(base_url('admin/payroll?tab=components'));

        $comp = $this->db->table('org_companies')->orderBy('id', 'ASC')->get()->getRowArray();
        $this->assertEquals(15000.0, (float) $comp['payroll_late_penalty']);

        // 2. Create & Edit Master Component; BASIC cannot be deleted
        $this->withSession($adminSession)->post('admin/payroll/component/save', [
            csrf_token()     => csrf_hash(),
            'code'           => 'COMM',
            'name'           => 'Tunjangan Komunikasi',
            'type'           => 'earning',
            'default_amount' => 150000,
        ])->assertRedirectTo(base_url('admin/payroll?tab=components'));

        $comm = $this->db->table('pay_components')->where('code', 'COMM')->get()->getRowArray();
        $this->assertNotNull($comm);

        $this->withSession($adminSession)->post('admin/payroll/component/save/' . $comm['id'], [
            csrf_token()     => csrf_hash(),
            'code'           => 'COMM',
            'name'           => 'Tunjangan Internet & Pulsa',
            'type'           => 'earning',
            'default_amount' => 200000,
            'is_active'      => '1',
        ])->assertRedirectTo(base_url('admin/payroll?tab=components'));

        $updatedComm = $this->db->table('pay_components')->where('id', $comm['id'])->get()->getRowArray();
        $this->assertSame('Tunjangan Internet & Pulsa', $updatedComm['name']);

        $basic = $this->db->table('pay_components')->where('code', 'BASIC')->get()->getRowArray();
        $this->withSession($adminSession)->post('admin/payroll/component/delete/' . $basic['id'], [
            csrf_token() => csrf_hash(),
        ])->assertRedirectTo(base_url('admin/payroll?tab=components'));
        $this->assertNotNull($this->db->table('pay_components')->where('code', 'BASIC')->get()->getRowArray());

        // 3. Bulk Save Employee Salary & Bank Account from Pegawai Detail Tab
        $this->withSession($adminSession)->post('admin/payroll/salary/save', [
            csrf_token()        => csrf_hash(),
            'id_pegawai'        => 1,
            'redirect_to'       => 'pegawai_detail',
            'bank_name'         => 'BCA',
            'bank_account_no'   => '8800112233',
            'bank_account_name' => 'Pegawai Satu',
            'amounts'           => [
                $basic['id'] => '5500000',
                $comm['id']  => '250000',
            ],
        ])->assertRedirectTo(base_url('admin/data_pegawai/detail/1?tab=gaji'));

        $emp = $this->db->table('mst_pegawai')->where('id', 1)->get()->getRowArray();
        $this->assertSame('BCA', $emp['bank_name']);
        $this->assertSame('8800112233', $emp['bank_account_no']);

        $detailGaji = $this->withSession($adminSession)->get('admin/data_pegawai/detail/1?tab=gaji');
        $detailGaji->assertOK();
        $detailGaji->assertSee('Edit Gaji &amp; Rekening Pegawai');

        // 4. Generate Draft Payroll Run -> Edit Draft Item -> Recalculate preserves adjustment
        $this->withSession($adminSession)->post('admin/payroll/generate', [
            csrf_token()   => csrf_hash(),
            'period_month' => 11,
            'period_year'  => 2026,
            'notes'        => 'Draft Nov Editable',
        ])->assertRedirect();

        $run = $this->db->table('pay_runs')->orderBy('id', 'DESC')->get()->getRowArray();
        $this->assertEquals(15000.0, (float) $run['late_penalty_per_day']);

        $item = $this->db->table('pay_run_items')->where('payroll_run_id', $run['id'])->where('id_pegawai', 1)->get()->getRowArray();
        $this->assertNotNull($item);

        $this->withSession($adminSession)->post('admin/payroll/run/item/save/' . $item['id'], [
            csrf_token()           => csrf_hash(),
            'late_count'           => 2,
            'adjustment_earning'   => 500000,
            'adjustment_deduction' => 100000,
            'adjustment_notes'     => 'Bonus target Q4 dan cicilan koperasi',
        ])->assertRedirectTo(base_url('admin/payroll/show/' . $run['id']));

        $editedItem = $this->db->table('pay_run_items')->where('id', $item['id'])->get()->getRowArray();
        $this->assertEquals(500000.0, (float) $editedItem['adjustment_earning']);
        $this->assertEquals(100000.0, (float) $editedItem['adjustment_deduction']);
        $this->assertSame('Bonus target Q4 dan cicilan koperasi', $editedItem['adjustment_notes']);

        // Update BASIC salary then Recalculate Draft -> new BASIC applies & manual adjustment stays intact
        $this->withSession($adminSession)->post('admin/payroll/salary/save', [
            csrf_token() => csrf_hash(),
            'id_pegawai' => 1,
            'amounts'    => [
                $basic['id'] => '6000000',
                $comm['id']  => '250000',
            ],
        ])->assertRedirect();

        $this->withSession($adminSession)->post('admin/payroll/run/recalculate/' . $run['id'], [
            csrf_token()           => csrf_hash(),
            'late_penalty_per_day' => 20000,
        ])->assertRedirectTo(base_url('admin/payroll/show/' . $run['id']));

        $recalcItem = $this->db->table('pay_run_items')->where('payroll_run_id', $run['id'])->where('id_pegawai', 1)->get()->getRowArray();
        $this->assertEquals(6000000.0, (float) $recalcItem['base_salary']);
        $this->assertEquals(500000.0, (float) $recalcItem['adjustment_earning']);

        // Payslip shows adjustment note & employee bank
        $slipView = $this->withSession($adminSession)->get('admin/payroll/payslip/' . $recalcItem['id']);
        $slipView->assertOK();
        $slipView->assertSee('8800112233');
        $slipView->assertSee('Bonus target Q4 dan cicilan koperasi');

        // 5. Delete Draft Run cleanly
        $this->withSession($adminSession)->post('admin/payroll/run/delete/' . $run['id'], [
            csrf_token() => csrf_hash(),
        ])->assertRedirectTo(base_url('admin/payroll?tab=runs'));
        $this->assertNull($this->db->table('pay_runs')->where('id', $run['id'])->get()->getRowArray());
    }

    public function testHolidaysWorkdaysMonthlyAlphaRecapAndPayrollAlphaDeduction(): void
    {
        $adminSession = [
            'user_id'    => 1,
            'id_pegawai' => 1,
            'username'   => 'admin',
            'role_id'    => 1,
            'role_name'  => 'admin',
            'role'       => 'admin',
            'logged_in'  => true,
        ];

        // 1. Add holiday on 2026-11-10 (Tuesday)
        $this->withSession($adminSession)->post('admin/lokasi_presensi/holidays/save', [
            csrf_token()   => csrf_hash(),
            'holiday_date' => '2026-11-10',
            'name'         => 'Hari Pahlawan Perusahaan',
        ])->assertRedirectTo(base_url('admin/lokasi_presensi'));

        // Rekap Harian on holiday date shows Holiday banner & not Alpha
        $holidayRecap = $this->withSession($adminSession)->get('admin/rekap_harian?tanggal=2026-11-10');
        $holidayRecap->assertOK();
        $holidayRecap->assertSee('Hari Pahlawan Perusahaan');
        $holidayRecap->assertDontSee('Alpha (Tanpa Keterangan)');

        // Rekap Harian on regular past workday (2026-11-06 Friday) with no check-in shows Alpha
        $alphaRecap = $this->withSession($adminSession)->get('admin/rekap_harian?tanggal=2026-11-06');
        $alphaRecap->assertOK();
        $alphaRecap->assertSee('Alpha (Tanpa Keterangan)');

        // 2. Rekap Bulanan includes employee even with 0 check-ins and displays Alpha days
        $monthlyRecap = $this->withSession($adminSession)->get('admin/rekap_bulanan?month=11&year=2026');
        $monthlyRecap->assertOK();
        $monthlyRecap->assertSee('John Doe');
        $monthlyRecap->assertSee('20 hr'); // 21 Mon-Fri days in Nov 2026 minus 1 holiday = 20 workdays

        // 3. Employee self-service Rekap Presensi shows Alpha count and daily statuses
        $selfSession = [
            'logged_in'  => true,
            'user_id'    => 1,
            'id_pegawai' => 1,
            'role'       => 'Pegawai',
        ];
        $selfRecap = $this->withSession($selfSession)->get('rekap_presensi?bulan=11&tahun=2026');
        $selfRecap->assertOK();
        $selfRecap->assertSee('20 hari');
        $selfRecap->assertSee('Alpha');

        // 4. Payroll Generate & Draft Alpha correction deducts salary cleanly
        $this->withSession($adminSession)->post('admin/payroll/generate', [
            csrf_token()            => csrf_hash(),
            'period_month'          => 11,
            'period_year'           => 2026,
            'alpha_mode'            => 'fixed',
            'alpha_penalty_per_day' => 50000,
        ])->assertRedirect();

        $run  = $this->db->table('pay_runs')->orderBy('id', 'DESC')->get()->getRowArray();
        $item = $this->db->table('pay_run_items')->where('payroll_run_id', $run['id'])->where('id_pegawai', 1)->get()->getRowArray();
        $this->assertSame(20, (int) $item['working_days']);
        $this->assertSame(20, (int) $item['alpha_days']);
        $this->assertEquals(1000000.0, (float) $item['alpha_deduction']); // 20 * 50,000

        // Correct alpha_days on draft down to 2 -> alpha_deduction updates to 100,000
        $this->withSession($adminSession)->post('admin/payroll/run/item/save/' . $item['id'], [
            csrf_token() => csrf_hash(),
            'late_count' => 0,
            'alpha_days' => 2,
        ])->assertRedirectTo(base_url('admin/payroll/show/' . $run['id']));

        $updatedItem = $this->db->table('pay_run_items')->where('id', $item['id'])->get()->getRowArray();
        $this->assertSame(2, (int) $updatedItem['alpha_days']);
        $this->assertEquals(100000.0, (float) $updatedItem['alpha_deduction']);
    }

    public function testHealthzEndpointReturnsReadinessJsonWithoutAuth(): void
    {
        $res = $this->get('healthz');
        $res->assertStatus(200);
        $json = json_decode((string) $res->getJSON(), true);
        $this->assertIsArray($json);
        $this->assertSame('ok', $json['status'] ?? null);
        $this->assertSame('up', $json['db'] ?? null);
        $this->assertSame('skipped', $json['redis'] ?? null);
        $this->assertTrue($json['writable'] ?? false);
    }

    public function testHealthzReportsDegradedWhenRedisSessionIsUnreachable(): void
    {
        $sessionCfg       = config(\Config\Session::class);
        $origDriver       = $sessionCfg->driver;
        $origSavePath     = $sessionCfg->savePath;
        $sessionCfg->driver   = \CodeIgniter\Session\Handlers\RedisHandler::class;
        $sessionCfg->savePath = 'tcp://127.0.0.1:63999';

        try {
            $res = $this->get('healthz');
            $res->assertStatus(503);
            $json = json_decode((string) $res->getJSON(), true);
            $this->assertSame('degraded', $json['status'] ?? null);
            $this->assertSame('down', $json['redis'] ?? null);
        } finally {
            $sessionCfg->driver   = $origDriver;
            $sessionCfg->savePath = $origSavePath;
        }
    }

    public function testDockerBootstrapCommandIsIdempotent(): void
    {
        $beforeUsers     = $this->db->table('mst_users')->countAllResults();
        $beforeLocations = $this->db->table('mst_lokasi_presensi')->countAllResults();
        $beforeRoles     = $this->db->table('sys_roles')->countAllResults();

        $exitCode = \Config\Services::commands()->run('erp:docker-bootstrap', []);
        $this->assertSame(0, $exitCode);

        $this->assertSame($beforeUsers, $this->db->table('mst_users')->countAllResults());
        $this->assertSame($beforeLocations, $this->db->table('mst_lokasi_presensi')->countAllResults());
        $this->assertSame($beforeRoles, $this->db->table('sys_roles')->countAllResults());
    }
}
