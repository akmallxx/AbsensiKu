<?php

namespace Modules\Presensi\Controllers\Pegawai;

use App\Controllers\BaseController;
use App\Core\AttendancePolicyService;
use App\Core\AuditService;
use Modules\LokasiPresensi\Models\LokasiPresensiModel;
use Modules\Pegawai\Models\PegawaiModel;
use Modules\Presensi\Models\PresensiModel;

class Corrections extends BaseController
{
    public function index()
    {
        $db        = \Config\Database::connect();
        $pegawaiId = (int) session()->get('id_pegawai');

        $rows = $db->table('hr_attendance_corrections')
            ->where('id_pegawai', $pegawaiId)
            ->orderBy('id', 'DESC')
            ->limit(50)
            ->get()
            ->getResultArray();

        $prefillDate = trim((string) $this->request->getGet('work_date')) ?: date('Y-m-d');
        $prefillType = trim((string) $this->request->getGet('type')) ?: 'missed_in';

        $existing = (new PresensiModel())
            ->where('id_pegawai', $pegawaiId)
            ->where('tanggal_masuk', $prefillDate)
            ->first();

        $peg    = (new PegawaiModel())->find($pegawaiId);
        $lokasi = $peg ? (new LokasiPresensiModel())->find((int) ($peg['lokasi_presensi'] ?? 0)) : null;
        $sched  = AttendancePolicyService::resolveShiftSchedule($pegawaiId, $prefillDate, $lokasi, $db);

        $prefillIn  = $existing['jam_masuk'] ?? $sched['start_time'];
        $prefillOut = (! empty($existing['jam_keluar']) && $existing['jam_keluar'] !== '00:00:00')
            ? $existing['jam_keluar']
            : $sched['end_time'];

        return view('Modules\Presensi\Views\pegawai\corrections', [
            'title'       => 'Koreksi Presensi Saya',
            'subtitle'    => 'Ajukan koreksi jika lupa presensi masuk/pulang atau terkendala teknis.',
            'rows'        => $rows,
            'prefillDate' => $prefillDate,
            'prefillType' => $prefillType,
            'prefillIn'   => substr((string) $prefillIn, 0, 5),
            'prefillOut'  => substr((string) $prefillOut, 0, 5),
        ]);
    }

    public function save()
    {
        $db        = \Config\Database::connect();
        $pegawaiId = (int) session()->get('id_pegawai');

        $workDate = trim((string) $this->request->getPost('work_date'));
        $type     = trim((string) $this->request->getPost('correction_type')) ?: 'missed_both';
        $reqIn    = trim((string) $this->request->getPost('requested_in'));
        $reqOut   = trim((string) $this->request->getPost('requested_out'));
        $reason   = trim((string) $this->request->getPost('reason'));

        $allowedTypes = ['missed_in', 'missed_out', 'missed_both', 'time_adjustment'];
        if (! in_array($type, $allowedTypes, true)) {
            $type = 'missed_both';
        }

        if ($workDate === '' || $reason === '') {
            return redirect()->back()->withInput()->with('error', 'Tanggal dan alasan koreksi wajib diisi.');
        }

        $peg    = (new PegawaiModel())->find($pegawaiId);
        $lokasi = $peg ? (new LokasiPresensiModel())->find((int) ($peg['lokasi_presensi'] ?? 0)) : null;
        $today  = AttendancePolicyService::nowForBranch($lokasi)['date'];
        if ($workDate > $today) {
            return redirect()->back()->withInput()->with('error', 'Tidak dapat mengajukan koreksi untuk tanggal di masa depan.');
        }

        $existingAttendance = (new PresensiModel())
            ->where('id_pegawai', $pegawaiId)
            ->where('tanggal_masuk', $workDate)
            ->first();

        if ($type === 'missed_out' && $reqIn === '' && $existingAttendance) {
            $reqIn = substr((string) $existingAttendance['jam_masuk'], 0, 5);
        }
        if ($reqIn === '') {
            return redirect()->back()->withInput()->with('error', 'Jam masuk wajib diisi.');
        }
        if ($type === 'missed_out' && $reqOut === '') {
            return redirect()->back()->withInput()->with('error', 'Jam keluar wajib diisi untuk koreksi lupa presensi pulang.');
        }
        if ($reqOut !== '' && AttendancePolicyService::calculateDuration($reqIn, $reqOut)['seconds'] <= 0) {
            return redirect()->back()->withInput()->with('error', 'Jam keluar harus lebih besar dari jam masuk.');
        }

        $pendingDup = $db->table('hr_attendance_corrections')
            ->where('id_pegawai', $pegawaiId)
            ->where('work_date', $workDate)
            ->where('status', 'pending')
            ->countAllResults();
        if ($pendingDup > 0) {
            return redirect()->back()->withInput()->with('error', 'Masih ada pengajuan koreksi pending untuk tanggal tersebut.');
        }

        $evidenceName = null;
        $file         = $this->request->getFile('evidence_file');
        if ($file && $file->getError() !== UPLOAD_ERR_NO_FILE) {
            if (! $this->validate([
                'evidence_file' => [
                    'rules'  => 'uploaded[evidence_file]|ext_in[evidence_file,png,jpg,jpeg,webp,pdf]|max_size[evidence_file,2048]',
                    'errors' => [
                        'ext_in'   => 'Bukti hanya mendukung PNG, JPG, WEBP, atau PDF.',
                        'max_size' => 'Ukuran file bukti maksimal 2MB.',
                    ],
                ],
            ])) {
                return redirect()->back()->withInput()->with('error', $this->validator->getError('evidence_file'));
            }
            $dir = FCPATH . 'uploads/corrections';
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $evidenceName = $file->getRandomName();
            $file->move($dir, $evidenceName);
        }

        $data = [
            'id_pegawai'      => $pegawaiId,
            'work_date'       => $workDate,
            'correction_type' => $type,
            'requested_in'    => strlen($reqIn) === 5 ? $reqIn . ':00' : $reqIn,
            'requested_out'   => $reqOut !== '' ? (strlen($reqOut) === 5 ? $reqOut . ':00' : $reqOut) : null,
            'reason'          => $reason,
            'evidence_file'   => $evidenceName,
            'status'          => 'pending',
            'created_at'      => date('Y-m-d H:i:s'),
            'updated_at'      => date('Y-m-d H:i:s'),
        ];

        $db->table('hr_attendance_corrections')->insert($data);
        AuditService::log('create', 'hr_attendance_corrections', $db->insertID(), "Pengajuan koreksi mandiri ({$type}) {$workDate}");

        return redirect()->to(base_url('my/corrections'))->with('success', 'Pengajuan koreksi presensi berhasil dikirim dan menunggu persetujuan HR.');
    }

    public function delete($id)
    {
        $db        = \Config\Database::connect();
        $pegawaiId = (int) session()->get('id_pegawai');

        $row = $db->table('hr_attendance_corrections')
            ->where('id', (int) $id)
            ->where('id_pegawai', $pegawaiId)
            ->get()
            ->getRowArray();

        if (! $row || $row['status'] !== 'pending') {
            return redirect()->to(base_url('my/corrections'))->with('error', 'Hanya pengajuan berstatus Menunggu yang dapat dibatalkan.');
        }

        if (! empty($row['evidence_file'])) {
            $path = FCPATH . 'uploads/corrections/' . basename((string) $row['evidence_file']);
            if (is_file($path)) {
                unlink($path);
            }
        }

        $db->table('hr_attendance_corrections')->where('id', (int) $id)->delete();
        AuditService::log('delete', 'hr_attendance_corrections', $id, 'Batalkan koreksi presensi #' . $id);

        return redirect()->to(base_url('my/corrections'))->with('success', 'Pengajuan koreksi dibatalkan.');
    }
}
