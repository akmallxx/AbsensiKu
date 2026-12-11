<?php

namespace Modules\Leave\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\AuditService;
use Modules\Pegawai\Models\PegawaiModel;

class Overtimes extends BaseController
{
    public function index()
    {
        $db        = \Config\Database::connect();
        $overtimes = $db->table('hr_overtimes o')
            ->select('o.*, p.nama as nama_pegawai, p.nip')
            ->join('mst_pegawai p', 'p.id = o.id_pegawai')
            ->orderBy('o.id', 'DESC')
            ->limit(50)
            ->get()
            ->getResultArray();

        $corrections = $db->table('hr_attendance_corrections c')
            ->select('c.*, p.nama as nama_pegawai, p.nip')
            ->join('mst_pegawai p', 'p.id = c.id_pegawai')
            ->orderBy('c.id', 'DESC')
            ->limit(50)
            ->get()
            ->getResultArray();

        return view('Modules\Leave\Views\overtimes', [
            'title'       => 'Lembur & Koreksi Presensi',
            'subtitle'    => 'Persetujuan jam lembur untuk payroll dan penyesuaian check-in/out.',
            'overtimes'   => $overtimes,
            'corrections' => $corrections,
            'pegawaiList' => (new PegawaiModel())->orderBy('nama', 'ASC')->findAll(),
        ]);
    }

    public function storeOvertime()
    {
        $db    = \Config\Database::connect();
        $start = (string) $this->request->getPost('start_time');
        $end   = (string) $this->request->getPost('end_time');
        $mins  = max(0, (int) round((strtotime($end) - strtotime($start)) / 60));

        $db->table('hr_overtimes')->insert([
            'id_pegawai' => (int) $this->request->getPost('id_pegawai'),
            'work_date'  => $this->request->getPost('work_date'),
            'start_time' => $start,
            'end_time'   => $end,
            'minutes'    => $mins,
            'reason'     => trim((string) $this->request->getPost('reason')),
            'status'     => 'pending',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        AuditService::log('create', 'hr_overtimes', $db->insertID(), "Input lembur {$mins} menit");

        return redirect()->to(base_url('admin/overtimes'))->with('success', 'Pengajuan lembur dicatat.');
    }

    public function updateOvertimeStatus($id, $status)
    {
        $db     = \Config\Database::connect();
        $target = $status === 'approved' ? 'approved' : 'rejected';
        $db->table('hr_overtimes')->where('id', (int) $id)->update([
            'status'      => $target,
            'approved_by' => session()->get('user_id'),
            'approved_at' => date('Y-m-d H:i:s'),
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);

        AuditService::log($target === 'approved' ? 'approve' : 'reject', 'hr_overtimes', $id, "Lembur #{$id} {$target}");

        return redirect()->to(base_url('admin/overtimes'))->with('success', 'Status lembur diperbarui.');
    }

    public function storeCorrection()
    {
        $db = \Config\Database::connect();
        $db->table('hr_attendance_corrections')->insert([
            'id_pegawai'    => (int) $this->request->getPost('id_pegawai'),
            'work_date'     => $this->request->getPost('work_date'),
            'requested_in'  => $this->request->getPost('requested_in'),
            'requested_out' => $this->request->getPost('requested_out') ?: null,
            'reason'        => trim((string) $this->request->getPost('reason')),
            'status'        => 'pending',
            'created_at'    => date('Y-m-d H:i:s'),
            'updated_at'    => date('Y-m-d H:i:s'),
        ]);

        AuditService::log('create', 'hr_attendance_corrections', $db->insertID(), 'Buat koreksi presensi');

        return redirect()->to(base_url('admin/overtimes'))->with('success', 'Koreksi presensi ditambahkan.');
    }

    public function updateCorrectionStatus($id, $status)
    {
        $db     = \Config\Database::connect();
        $row    = $db->table('hr_attendance_corrections')->where('id', (int) $id)->get()->getRowArray();
        $target = $status === 'approved' ? 'approved' : 'rejected';

        if ($row) {
            $db->table('hr_attendance_corrections')->where('id', (int) $id)->update([
                'status'      => $target,
                'approved_by' => session()->get('user_id'),
                'approved_at' => date('Y-m-d H:i:s'),
                'updated_at'  => date('Y-m-d H:i:s'),
            ]);

            if ($target === 'approved') {
                $existing = $db->table('dat_presensi')
                    ->where('id_pegawai', $row['id_pegawai'])
                    ->where('tanggal_masuk', $row['work_date'])
                    ->get()
                    ->getRowArray();

                if ($existing) {
                    $updateRow = [
                        'jam_masuk'     => $row['requested_in'],
                        'jam_keluar'    => $row['requested_out'] ?: $existing['jam_keluar'],
                        'catatan_masuk' => trim(($existing['catatan_masuk'] ?? '') . ' [Koreksi #' . $row['id'] . ']'),
                    ];
                    if (! empty($row['requested_out'])) {
                        $updateRow['tanggal_keluar'] = $row['work_date'];
                    }
                    $db->table('dat_presensi')->where('id', $existing['id'])->update($updateRow);
                } else {
                    $peg = $db->table('mst_pegawai')->where('id', $row['id_pegawai'])->get()->getRowArray();
                    $db->table('dat_presensi')->insert([
                        'id_pegawai'      => $row['id_pegawai'],
                        'tanggal_masuk'   => $row['work_date'],
                        'jam_masuk'       => $row['requested_in'],
                        'foto_masuk'      => '',
                        'catatan_masuk'   => 'Koreksi disetujui: ' . $row['reason'],
                        'tanggal_keluar'  => $row['requested_out'] ? $row['work_date'] : '0000-00-00',
                        'jam_keluar'      => $row['requested_out'] ?: '00:00:00',
                        'foto_keluar'     => '',
                        'catatan_keluar'  => '',
                        'lokasi_presensi' => (int) ($peg['lokasi_presensi'] ?? 1),
                    ]);
                }
            }

            AuditService::log($target === 'approved' ? 'approve' : 'reject', 'hr_attendance_corrections', $id, "Koreksi #{$id} {$target}");
        }

        return redirect()->to(base_url('admin/overtimes'))->with('success', 'Status koreksi presensi diperbarui.');
    }
}
