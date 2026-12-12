<?php

namespace Modules\Presensi\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\AttendancePolicyService;
use App\Core\AuditService;
use Modules\LokasiPresensi\Models\LokasiPresensiModel;
use Modules\Pegawai\Models\PegawaiModel;
use Modules\Presensi\Models\PresensiModel;

class RekapHarian extends BaseController
{
    public function index()
    {
        $presensiModel = new PresensiModel();
        $tanggal       = $this->request->getGet('tanggal') ?: date('Y-m-d');
        $q             = trim((string) $this->request->getGet('q'));
        $branch        = $this->request->getGet('branch') ?: erp_active_branch_id();

        $builder = $presensiModel
            ->select('dat_presensi.*, mst_pegawai.nama, mst_pegawai.nip, mst_lokasi_presensi.nama_lokasi, mst_lokasi_presensi.jam_masuk as batas_masuk')
            ->join('mst_pegawai', 'mst_pegawai.id = dat_presensi.id_pegawai', 'left')
            ->join('mst_lokasi_presensi', 'mst_lokasi_presensi.id = dat_presensi.lokasi_presensi', 'left')
            ->where('dat_presensi.tanggal_masuk', $tanggal);

        if ($branch) {
            $builder->where('dat_presensi.lokasi_presensi', (int) $branch);
        }
        if ($q !== '') {
            $builder->groupStart()
                ->like('mst_pegawai.nama', $q)
                ->orLike('mst_pegawai.nip', $q)
                ->groupEnd();
        }

        $rekapHarian = $builder->orderBy('dat_presensi.jam_masuk', 'ASC')->paginate(20, 'rekap');

        foreach ($rekapHarian as &$rh) {
            $sched = AttendancePolicyService::resolveShiftSchedule(
                (int) $rh['id_pegawai'],
                (string) $rh['tanggal_masuk'],
                ['id' => $rh['lokasi_presensi'] ?? null, 'jam_masuk' => $rh['batas_masuk'] ?: '09:00:00']
            );
            $eval                = AttendancePolicyService::evaluateLateness($rh['jam_masuk'] ?? '', $sched['start_time'], $sched['grace_minutes']);
            $dur                 = AttendancePolicyService::calculateDuration(
                $rh['jam_masuk'] ?? '',
                $rh['jam_keluar'] ?? '',
                $rh['tanggal_masuk'] ?? null,
                $rh['tanggal_keluar'] ?? null
            );
            $rh['keterlambatan'] = $eval['label'];
            $rh['durasi']        = $dur['label'];
            $rh['missing_out']   = empty($rh['jam_keluar']) || $rh['jam_keluar'] === '00:00:00';
        }
        unset($rh);

        // Identify active employees who have not checked in on $tanggal (human-error & Alpha monitoring)
        $db         = \Config\Database::connect();
        $pegBuilder = $db->table('mst_pegawai p')
            ->select('p.id, p.nip, p.nama, p.lokasi_presensi, p.join_date, lp.nama_lokasi, lp.jam_masuk, lp.jam_pulang, lp.zona_waktu, lp.work_days')
            ->join('mst_users u', 'u.id_pegawai = p.id', 'left')
            ->join('mst_lokasi_presensi lp', 'lp.id = p.lokasi_presensi', 'left')
            ->where('u.status', 'Aktif');
        if ($branch) {
            $pegBuilder->where('p.lokasi_presensi', (int) $branch);
        }
        if ($q !== '') {
            $pegBuilder->groupStart()
                ->like('p.nama', $q)
                ->orLike('p.nip', $q)
                ->groupEnd();
        }
        $activeEmployees = $pegBuilder->orderBy('p.nama', 'ASC')->get()->getResultArray();

        $dayStats = AttendancePolicyService::summarizePeriodForEmployees($activeEmployees, $tanggal, $tanggal, $db, true);

        $checkedInIds = [];
        foreach ($db->table('dat_presensi')->select('id_pegawai')->where('tanggal_masuk', $tanggal)->get()->getResultArray() as $ci) {
            $checkedInIds[(int) $ci['id_pegawai']] = true;
        }

        $missingCheckins = [];
        $summaryCounts   = [
            'present' => 0,
            'late'    => 0,
            'leave'   => 0,
            'alpha'   => 0,
            'pending' => 0,
            'holiday' => 0,
        ];

        foreach ($activeEmployees as $emp) {
            $eid  = (int) $emp['id'];
            $stat = $dayStats[$eid] ?? null;
            $day  = $stat['daily'][0] ?? null;
            $code = $day['code'] ?? 'pending';
            if (isset($summaryCounts[$code])) {
                $summaryCounts[$code]++;
            }

            if (! isset($checkedInIds[$eid]) && $day && ! in_array($code, ['holiday', 'pre_join'], true)) {
                $emp['day_code']   = $code;
                $emp['day_status'] = $day['status'];
                $emp['leave_note'] = $code === 'leave' ? ($day['note'] ?? 'Izin / Cuti') : null;
                $missingCheckins[] = $emp;
            }
        }

        $holidayMap  = AttendancePolicyService::getHolidayMap($tanggal, $tanggal, $branch ? (int) $branch : null, $db);
        $holidayName = $holidayMap[$tanggal] ?? null;

        return view('Modules\Presensi\Views\admin\rekap_harian\rekap_harian', [
            'title'           => 'Presensi Harian',
            'subtitle'        => 'Monitoring check-in, check-out, keterlambatan, izin, dan pegawai tidak hadir (Alpha).',
            'rekap_harian'    => $rekapHarian,
            'missingCheckins' => $missingCheckins,
            'summaryCounts'   => $summaryCounts,
            'holidayName'     => $holidayName,
            'pager'           => $presensiModel->pager,
            'tanggal'         => $tanggal,
            'q'               => $q,
            'branch'          => $branch,
            'branches'        => erp_branches(),
        ]);
    }

    public function form($id = null)
    {
        $presensiModel = new PresensiModel();
        $pegawaiModel  = new PegawaiModel();
        $lokasiModel   = new LokasiPresensiModel();

        $row = $id ? $presensiModel->find($id) : null;
        if ($id && ! $row) {
            return redirect()->to(base_url('admin/rekap_harian'))->with('error', 'Data presensi tidak ditemukan.');
        }

        $prefillPegawaiId = (int) $this->request->getGet('id_pegawai');
        $prefillTanggal   = trim((string) $this->request->getGet('tanggal'));
        if (! $row && $prefillPegawaiId > 0) {
            $peg = $pegawaiModel->find($prefillPegawaiId);
            $row = [
                'id_pegawai'      => $prefillPegawaiId,
                'lokasi_presensi' => (int) ($peg['lokasi_presensi'] ?? 1),
                'tanggal_masuk'   => $prefillTanggal !== '' ? $prefillTanggal : date('Y-m-d'),
                'jam_masuk'       => '09:00:00',
            ];
        }

        return view('Modules\Presensi\Views\admin\rekap_harian\form', [
            'title'        => $id ? 'Edit Presensi Harian' : 'Tambah Presensi Harian',
            'breadcrumbs'  => [
                ['label' => 'Presensi Harian', 'url' => base_url('admin/rekap_harian')],
                ['label' => $id ? 'Edit' : 'Tambah'],
            ],
            'rekap_harian' => $row,
            'pegawai'      => $pegawaiModel->orderBy('nama', 'ASC')->findAll(),
            'lokasiList'   => $lokasiModel->orderBy('nama_lokasi', 'ASC')->findAll(),
        ]);
    }

    public function save($id = null)
    {
        $presensiModel = new PresensiModel();
        $pegawaiModel  = new PegawaiModel();

        $idPegawai = (int) $this->request->getPost('id_pegawai');
        $pegawai   = $pegawaiModel->find($idPegawai);
        if (! $pegawai) {
            return redirect()->back()->withInput()->with('error', 'Pegawai tidak ditemukan.');
        }

        $tanggalMasuk  = trim((string) $this->request->getPost('tanggal_masuk'));
        $jamMasuk      = trim((string) $this->request->getPost('jam_masuk'));
        $tanggalKeluar = trim((string) $this->request->getPost('tanggal_keluar'));
        $jamKeluar     = trim((string) $this->request->getPost('jam_keluar'));

        if ($tanggalMasuk === '' || $jamMasuk === '') {
            return redirect()->back()->withInput()->with('error', 'Tanggal dan jam masuk wajib diisi.');
        }

        // Prevent duplicate daily attendance records for the same employee & date
        $dupBuilder = $presensiModel->where('id_pegawai', $idPegawai)->where('tanggal_masuk', $tanggalMasuk);
        if ($id) {
            $dupBuilder->where('id !=', (int) $id);
        }
        if ($dupBuilder->first()) {
            return redirect()->back()->withInput()->with('error', 'Data presensi pegawai pada tanggal tersebut sudah ada. Silakan edit data yang sudah tercatat.');
        }

        if ($jamKeluar !== '' && $tanggalKeluar === '') {
            $tanggalKeluar = $tanggalMasuk;
        } elseif ($tanggalKeluar !== '' && $jamKeluar === '') {
            return redirect()->back()->withInput()->with('error', 'Jam keluar wajib diisi jika tanggal keluar diisi.');
        }

        if ($jamKeluar !== '') {
            $dur = AttendancePolicyService::calculateDuration($jamMasuk, $jamKeluar, $tanggalMasuk, $tanggalKeluar);
            if ($dur['seconds'] <= 0) {
                return redirect()->back()->withInput()->with('error', 'Waktu keluar harus lebih besar dari waktu masuk.');
            }
        }

        $lokasiId = (int) ($this->request->getPost('lokasi_presensi') ?: ($pegawai['lokasi_presensi'] ?? 1));
        $existing = $id ? $presensiModel->find($id) : null;

        $saveData = [
            'id_pegawai'      => $idPegawai,
            'tanggal_masuk'   => $tanggalMasuk,
            'jam_masuk'       => $jamMasuk,
            'catatan_masuk'   => trim((string) $this->request->getPost('catatan_masuk')),
            'tanggal_keluar'  => $tanggalKeluar !== '' ? $tanggalKeluar : '0000-00-00',
            'jam_keluar'      => $jamKeluar !== '' ? $jamKeluar : '00:00:00',
            'catatan_keluar'  => trim((string) $this->request->getPost('catatan_keluar')),
            'lokasi_presensi' => $lokasiId,
            'foto_masuk'      => $existing['foto_masuk'] ?? '',
            'foto_keluar'     => $existing['foto_keluar'] ?? '',
        ];

        if ($id) {
            $presensiModel->update($id, $saveData);
        } else {
            $presensiModel->insert($saveData);
        }

        AuditService::log($id ? 'update' : 'create', 'dat_presensi', $id ?: $presensiModel->getInsertID(), 'Simpan rekap harian pegawai #' . $idPegawai);

        return redirect()->to(base_url('admin/rekap_harian?tanggal=' . urlencode($tanggalMasuk)))
            ->with('success', 'Data presensi harian berhasil disimpan.');
    }

    public function detail($id)
    {
        $presensiModel = new PresensiModel();
        $row           = $presensiModel
            ->select('dat_presensi.*, mst_pegawai.nip, mst_pegawai.nama, mst_lokasi_presensi.nama_lokasi, mst_lokasi_presensi.jam_masuk as batas_masuk, mst_lokasi_presensi.zona_waktu')
            ->join('mst_pegawai', 'mst_pegawai.id = dat_presensi.id_pegawai', 'left')
            ->join('mst_lokasi_presensi', 'mst_lokasi_presensi.id = dat_presensi.lokasi_presensi', 'left')
            ->where('dat_presensi.id', $id)
            ->first();

        if (! $row) {
            return redirect()->to(base_url('admin/rekap_harian'))->with('error', 'Data presensi tidak ditemukan.');
        }

        $sched                = AttendancePolicyService::resolveShiftSchedule(
            (int) $row['id_pegawai'],
            (string) $row['tanggal_masuk'],
            ['id' => $row['lokasi_presensi'] ?? null, 'jam_masuk' => $row['batas_masuk'] ?: '09:00:00']
        );
        $eval                 = AttendancePolicyService::evaluateLateness($row['jam_masuk'] ?? '', $sched['start_time'], $sched['grace_minutes']);
        $dur                  = AttendancePolicyService::calculateDuration(
            $row['jam_masuk'] ?? '',
            $row['jam_keluar'] ?? '',
            $row['tanggal_masuk'] ?? null,
            $row['tanggal_keluar'] ?? null
        );
        $row['keterlambatan'] = $eval['label'];
        $row['durasi']        = $dur['label'];

        return view('Modules\Presensi\Views\admin\rekap_harian\detail', [
            'title'        => 'Detail Presensi — ' . ($row['nama'] ?? ''),
            'breadcrumbs'  => [
                ['label' => 'Presensi Harian', 'url' => base_url('admin/rekap_harian')],
                ['label' => 'Detail #' . $row['id']],
            ],
            'rekap_harian' => $row,
        ]);
    }

    public function delete($id)
    {
        $presensiModel = new PresensiModel();
        $row           = $presensiModel->find($id);

        if ($row) {
            $uploadDir = FCPATH . 'uploads/';
            foreach (['foto_masuk', 'foto_keluar'] as $col) {
                $file = basename((string) ($row[$col] ?? ''));
                if ($file !== '' && is_file($uploadDir . $file)) {
                    unlink($uploadDir . $file);
                }
            }
            $presensiModel->delete($id);
            AuditService::log('delete', 'dat_presensi', $id, 'Hapus data presensi #' . $id, $row, null);
            return redirect()->to(base_url('admin/rekap_harian'))->with('success', 'Data presensi berhasil dihapus.');
        }

        return redirect()->to(base_url('admin/rekap_harian'))->with('error', 'Data presensi tidak ditemukan.');
    }
}
