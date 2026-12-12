<?php

namespace Modules\Pegawai\Models;

use CodeIgniter\Model;

class PegawaiModel extends Model
{
    protected $table         = 'mst_pegawai';
    protected $primaryKey    = 'id';
    protected $allowedFields = [
        'nip',
        'nama',
        'jenis_kelamin',
        'alamat',
        'no_handphone',
        'jabatan',
        'lokasi_presensi',
        'foto',
        'id_jabatan',
        'id_department',
        'id_branch',
        'manager_id',
        'email',
        'employment_status',
        'join_date',
        'bank_name',
        'bank_account_no',
        'bank_account_name',
    ];

    public function detailPegawai($id)
    {
        return $this->select('mst_pegawai.*, mst_users.username, mst_users.status, mst_users.role, mst_users.email as user_email')
            ->join('mst_users', 'mst_users.id_pegawai = mst_pegawai.id', 'left')
            ->where('mst_pegawai.id', $id)
            ->first();
    }

    public function editPegawai($id)
    {
        return $this->select('mst_pegawai.*, mst_users.username, mst_users.password, mst_users.status, mst_users.role')
            ->join('mst_users', 'mst_users.id_pegawai = mst_pegawai.id', 'left')
            ->where('mst_pegawai.id', $id)
            ->first();
    }
}
