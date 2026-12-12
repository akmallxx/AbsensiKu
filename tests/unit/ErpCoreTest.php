<?php

use App\Core\AttendancePolicyService;
use App\Core\AuditService;
use App\Core\FaceVerificationService;
use App\Core\GeoService;
use App\Core\PermissionService;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\DatabaseTestTrait;
use Modules\Finance\Services\JournalService;
use Modules\Leave\Services\LeaveBalanceService;
use Modules\Payroll\Services\PayrollCalculatorService;

/**
 * @internal
 */
final class ErpCoreTest extends CIUnitTestCase
{
    use DatabaseTestTrait;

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

    public function testPayrollCalculatorComputesOvertimeAndDeductionsDeterministically(): void
    {
        $calc = new PayrollCalculatorService($this->db);

        $pegawai = ['id' => 1, 'nama' => 'John Doe'];
        $salaryRows = [
            ['code' => 'BASIC', 'name' => 'Gaji Pokok', 'type' => 'earning', 'amount' => 6000000],
            ['code' => 'TRANS', 'name' => 'Transport', 'type' => 'earning', 'amount' => 500000],
            ['code' => 'BPJS',  'name' => 'BPJS',       'type' => 'deduction', 'amount' => 150000],
        ];

        $item = $calc->calculateItemForEmployee(
            $pegawai,
            12,
            2026,
            $salaryRows,
            ['attendance_days' => 20, 'late_count' => 2],
            120,
            250000.0
        );

        // Overtime = round((6000000 / 173) * 2 * 1.5) = 104046
        $expectedOt = round((6000000 / 173.0) * 2.0 * 1.5, 0);
        // Deductions = 150000 + (2 * 25000) = 200000
        $expectedDed = 150000.0 + (2 * PayrollCalculatorService::LATE_PENALTY_PER_DAY);
        $expectedNet = 6000000.0 + 500000.0 + $expectedOt + 250000.0 - $expectedDed;

        $this->assertSame($expectedOt, $item['overtime_pay']);
        $this->assertSame($expectedDed, $item['deductions']);
        $this->assertSame($expectedNet, $item['net_pay']);
        $this->assertSame(20, $item['attendance_days']);
        $this->assertSame(2, $item['late_count']);
    }

    public function testJournalServiceRejectsImbalancedAndPostsBalancedEntries(): void
    {
        $cash = $this->db->table('fin_accounts')->where('code', '1101')->get()->getRowArray();
        $rev  = $this->db->table('fin_accounts')->where('code', '4101')->get()->getRowArray();

        $this->assertNotNull($cash);
        $this->assertNotNull($rev);

        $journalId = JournalService::post('2026-12-11', 'Pendapatan Proyek ERP', 'manual', null, [
            ['account_id' => $cash['id'], 'debit' => 1500000, 'credit' => 0, 'memo' => 'Kas masuk'],
            ['account_id' => $rev['id'],  'debit' => 0, 'credit' => 1500000, 'memo' => 'Pendapatan'],
        ], $this->db);

        $journal = $this->db->table('fin_journals')->where('id', $journalId)->get()->getRowArray();
        $this->assertSame(1500000.0, (float) $journal['total_debit']);
        $this->assertSame(1500000.0, (float) $journal['total_credit']);

        $this->expectException(InvalidArgumentException::class);
        JournalService::post('2026-12-11', 'Jurnal Tidak Balance', 'manual', null, [
            ['account_id' => $cash['id'], 'debit' => 100000, 'credit' => 0],
            ['account_id' => $rev['id'],  'debit' => 0, 'credit' => 50000],
        ], $this->db);
    }

    public function testLeaveBalanceAllocationAndDeductionPreventOverdraw(): void
    {
        $service = new LeaveBalanceService($this->db);
        $year    = (int) date('Y');

        $ok = $service->deduct(1, 'ANNUAL', $year, 3);
        $this->assertTrue($ok);

        $row = $this->db->table('hr_leave_balances lb')
            ->select('lb.*')
            ->join('hr_leave_types lt', 'lt.id = lb.leave_type_id')
            ->where('lb.id_pegawai', 1)
            ->where('lb.year', $year)
            ->where('lt.code', 'ANNUAL')
            ->get()
            ->getRowArray();

        $this->assertSame(3, (int) $row['used_days']);

        // Attempting to deduct more than remaining (9 days left) must fail
        $this->assertFalse($service->deduct(1, 'ANNUAL', $year, 15));
    }

    public function testAuditServiceRedactsSensitiveSecrets(): void
    {
        AuditService::log('update', 'mst_users', 1, 'Update password test', ['password' => 'secret123'], ['password' => 'newpass456']);

        $row = $this->db->table('sys_audit_logs')->orderBy('id', 'DESC')->get()->getRowArray();
        $this->assertNotNull($row);
        $this->assertStringNotContainsString('secret123', (string) $row['old_values']);
        $this->assertStringNotContainsString('newpass456', (string) $row['new_values']);
        $this->assertStringContainsString('[REDACTED]', (string) $row['new_values']);
    }

    public function testPermissionServiceResolvesRolesFromDatabase(): void
    {
        session()->set([
            'logged_in'  => true,
            'user_id'    => 1,
            'id_pegawai' => 1,
            'username'   => 'adminjoe',
            'role_id'    => 'Admin',
        ]);

        $perm = new PermissionService($this->db);
        $this->assertTrue($perm->hasRole('super_admin'));
        $this->assertTrue($perm->can('finance.manage'));
        $this->assertTrue($perm->can('payroll.approve'));
    }

    public function testGeoServiceParsesCoordinatesAndComputesAccurateHaversine(): void
    {
        $this->assertSame(-7.874859, GeoService::parseCoordinate('-7,874859', -90.0, 90.0));
        $this->assertNull(GeoService::parseCoordinate('95.5', -90.0, 90.0));
        $this->assertNull(GeoService::parseCoordinate('abc', -180.0, 180.0));
        $this->assertFalse(GeoService::isValidPair(0.0, 0.0));
        $this->assertTrue(GeoService::isValidPair(-7.874859, 110.35969));

        $this->assertSame(0, GeoService::distanceMeters(-7.874859, 110.35969, -7.874859, 110.35969));

        $dist = GeoService::distanceMeters(-7.874859, 110.35969, -7.873859, 110.35969);
        $this->assertGreaterThanOrEqual(105, $dist);
        $this->assertLessThanOrEqual(115, $dist);

        $lokasi = ['latitude' => '-7.874859', 'longitude' => '110.35969', 'radius' => 100];
        $inside = GeoService::checkGeofence(-7.874859, 110.35969, $lokasi, 12.4);
        $this->assertTrue($inside['ok']);
        $this->assertSame(12, $inside['accuracy']);

        $outside = GeoService::checkGeofence(-6.2, 106.816666, $lokasi, 1850.0);
        $this->assertFalse($outside['ok']);
        $this->assertNotNull($outside['error']);
        $this->assertStringContainsString('1,850 m', (string) $outside['error']);
    }

    public function testAttendancePolicyServiceRespectsShiftAndGracePeriod(): void
    {
        // Within 10-minute grace period on 09:00:00 -> Tepat Waktu
        $withinGrace = AttendancePolicyService::evaluateLateness('09:05:00', '09:00:00', 10);
        $this->assertFalse($withinGrace['is_late']);
        $this->assertSame('Tepat Waktu', $withinGrace['label']);

        // Beyond grace period -> Terlambat counted from start_time
        $late = AttendancePolicyService::evaluateLateness('09:15:00', '09:00:00', 10);
        $this->assertTrue($late['is_late']);
        $this->assertSame(900, $late['late_seconds']);
        $this->assertSame('Terlambat 15 menit', $late['label']);

        // Assigned afternoon shift (13:00 - 21:00, grace 15 min) overrides branch 09:00
        $this->db->table('hr_shifts')->insert([
            'code'          => 'SHF-AFT',
            'name'          => 'Shift Siang',
            'start_time'    => '13:00:00',
            'end_time'      => '21:00:00',
            'grace_minutes' => 15,
            'is_default'    => 0,
            'created_at'    => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);
        $shiftId = (int) $this->db->insertID();
        $this->db->table('hr_employee_shifts')->insert([
            'id_pegawai'     => 1,
            'shift_id'       => $shiftId,
            'effective_from' => '2026-01-01',
            'created_at'     => date('Y-m-d H:i:s'),
        ]);

        $sched = AttendancePolicyService::resolveShiftSchedule(1, '2026-12-11', ['jam_masuk' => '09:00:00'], $this->db);
        $this->assertSame('13:00:00', $sched['start_time']);
        $this->assertSame(15, $sched['grace_minutes']);
        $this->assertFalse(AttendancePolicyService::evaluateLateness('13:10:00', $sched['start_time'], $sched['grace_minutes'])['is_late']);

        // Duration guards incomplete & reversed checkout
        $this->assertSame(0, AttendancePolicyService::calculateDuration('09:00:00', '00:00:00')['seconds']);
        $this->assertSame(0, AttendancePolicyService::calculateDuration('09:00:00', '08:00:00', '2026-12-11', '2026-12-11')['seconds']);
        $this->assertSame(28800, AttendancePolicyService::calculateDuration('09:00:00', '17:00:00', '2026-12-11', '2026-12-11')['seconds']);
    }

    public function testFaceVerificationServiceValidatesDescriptorLivenessAndIdentity(): void
    {
        $this->assertNull(FaceVerificationService::parseDescriptor('[1,2,3]'));
        $vecA = array_fill(0, 128, 0.1);
        $vecB = array_fill(0, 128, 0.12); // close distance (~0.226 <= 0.50)
        $vecC = array_fill(0, 128, 0.9);  // far distance (~9.05 > 0.50)

        $this->assertCount(128, FaceVerificationService::parseDescriptor(json_encode($vecA)));

        // No profile yet -> fail
        $noProf = FaceVerificationService::verifyEmployeeFace(1, $vecA, true, 0.50, $this->db);
        $this->assertFalse($noProf['ok']);

        $saved = FaceVerificationService::saveProfile(1, 'Wajah Test', $vecA, '', 1, $this->db);
        $this->assertTrue($saved['ok']);

        // Missing liveness -> fail
        $noLive = FaceVerificationService::verifyEmployeeFace(1, $vecB, false, 0.50, $this->db);
        $this->assertFalse($noLive['ok']);

        // Mismatched face -> fail
        $wrongFace = FaceVerificationService::verifyEmployeeFace(1, $vecC, true, 0.50, $this->db);
        $this->assertFalse($wrongFace['ok']);

        // Matching face + liveness -> pass
        $ok = FaceVerificationService::verifyEmployeeFace(1, $vecB, true, 0.50, $this->db);
        $this->assertTrue($ok['ok']);
        $this->assertTrue($ok['verified']);
        $this->assertGreaterThan(70.0, $ok['confidence']);
    }

    public function testWorkdayHolidayCalendarAndAlphaDetectionWithPayrollDeduction(): void
    {
        // Week: Mon 2026-11-02 .. Sun 2026-11-08 (Mon-Fri workdays)
        // Tue 2026-11-03 = holiday; Wed-Thu 2026-11-04..05 = approved leave; Mon = present; Fri = Alpha
        $this->db->table('hr_holidays')->insert([
            'holiday_date' => '2026-11-03',
            'name'         => 'Hari Libur Uji',
            'branch_id'    => null,
            'is_active'    => 1,
            'created_at'   => date('Y-m-d H:i:s'),
        ]);
        $this->db->table('dat_presensi')->insert([
            'id_pegawai'      => 1,
            'tanggal_masuk'   => '2026-11-02',
            'jam_masuk'       => '08:55:00',
            'foto_masuk'      => '',
            'catatan_masuk'   => '',
            'tanggal_keluar'  => '2026-11-02',
            'jam_keluar'      => '17:00:00',
            'foto_keluar'     => '',
            'catatan_keluar'  => '',
            'lokasi_presensi' => 1,
        ]);
        $this->db->table('dat_ketidakhadiran')->insert([
            'id_pegawai'       => 1,
            'keterangan'       => 'Cuti Tahunan',
            'tanggal_awal'     => '2026-11-04',
            'tanggal_akhir'    => '2026-11-05',
            'deskripsi'        => 'Keperluan keluarga',
            'file'             => '',
            'status_pengajuan' => 'disetujui',
        ]);

        $emp   = $this->db->table('mst_pegawai')->where('id', 1)->get()->getRowArray();
        $stats = AttendancePolicyService::summarizePeriodForEmployees(
            [$emp],
            '2026-11-02',
            '2026-11-08',
            $this->db,
            true,
            ['date' => '2026-11-09', 'time' => '18:00:00']
        );

        $s = $stats[1];
        $this->assertSame(4, $s['working_days']); // Mon, Wed, Thu, Fri (Tue is holiday, Sat-Sun weekend)
        $this->assertSame(1, $s['attendance_days']);
        $this->assertSame(2, $s['leave_days']);
        $this->assertSame(1, $s['alpha_days']);

        // Payroll Alpha prorate vs fixed deduction
        $calc = new PayrollCalculatorService($this->db);
        $sal  = [['code' => 'BASIC', 'name' => 'Gaji Pokok', 'type' => 'earning', 'is_basic' => 1, 'amount' => 6000000]];

        $prorateItem = $calc->calculateItemForEmployee(
            $emp,
            11,
            2026,
            $sal,
            ['working_days' => 20, 'attendance_days' => 18, 'late_count' => 0, 'alpha_days' => 2],
            0,
            0.0,
            null,
            [],
            'prorate',
            0.0
        );
        $this->assertEquals(600000.0, $prorateItem['alpha_deduction']);
        $this->assertEquals(5400000.0, $prorateItem['net_pay']);

        $fixedItem = $calc->calculateItemForEmployee(
            $emp,
            11,
            2026,
            $sal,
            ['working_days' => 20, 'attendance_days' => 18, 'late_count' => 0, 'alpha_days' => 2],
            0,
            0.0,
            null,
            [],
            'fixed',
            75000.0
        );
        $this->assertEquals(150000.0, $fixedItem['alpha_deduction']);
        $this->assertEquals(5850000.0, $fixedItem['net_pay']);
    }
}
