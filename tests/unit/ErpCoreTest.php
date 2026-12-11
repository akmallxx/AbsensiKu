<?php

use App\Core\AuditService;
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
}
