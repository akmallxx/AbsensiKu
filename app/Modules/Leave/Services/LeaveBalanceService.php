<?php

namespace Modules\Leave\Services;

use CodeIgniter\Database\BaseConnection;

class LeaveBalanceService
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? \Config\Database::connect();
    }

    public function allocateForYear(int $year): int
    {
        $pegawaiList = $this->db->table('mst_pegawai')->get()->getResultArray();
        $leaveTypes  = $this->db->table('hr_leave_types')->get()->getResultArray();
        $created     = 0;

        foreach ($pegawaiList as $peg) {
            foreach ($leaveTypes as $lt) {
                $exists = $this->db->table('hr_leave_balances')
                    ->where('id_pegawai', $peg['id'])
                    ->where('leave_type_id', $lt['id'])
                    ->where('year', $year)
                    ->countAllResults();

                if ($exists === 0) {
                    $this->db->table('hr_leave_balances')->insert([
                        'id_pegawai'     => (int) $peg['id'],
                        'leave_type_id'  => (int) $lt['id'],
                        'year'           => $year,
                        'allocated_days' => (int) $lt['default_days'],
                        'used_days'      => 0,
                        'created_at'     => date('Y-m-d H:i:s'),
                        'updated_at'     => date('Y-m-d H:i:s'),
                    ]);
                    $created++;
                }
            }
        }

        return $created;
    }

    public function deduct(int $pegawaiId, string $leaveCode, int $year, int $days): bool
    {
        $bal = $this->db->table('hr_leave_balances lb')
            ->select('lb.*')
            ->join('hr_leave_types lt', 'lt.id = lb.leave_type_id')
            ->where('lb.id_pegawai', $pegawaiId)
            ->where('lb.year', $year)
            ->where('lt.code', $leaveCode)
            ->get()
            ->getRowArray();

        if (! $bal) {
            return false;
        }

        $remaining = (int) $bal['allocated_days'] - (int) $bal['used_days'];
        if ($remaining < $days) {
            return false;
        }

        $this->db->table('hr_leave_balances')->where('id', $bal['id'])->update([
            'used_days'  => (int) $bal['used_days'] + $days,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return true;
    }
}
