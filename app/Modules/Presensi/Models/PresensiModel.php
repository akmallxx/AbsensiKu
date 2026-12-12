<?php

namespace Modules\Presensi\Models;

use CodeIgniter\Model;

class PresensiModel extends Model
{
    protected $table            = 'dat_presensi';
    protected $primaryKey       = 'id';
    protected $allowedFields    = [
        'id_pegawai',
        'tanggal_masuk',
        'jam_masuk',
        'foto_masuk',
        'catatan_masuk',
        'tanggal_keluar',
        'jam_keluar',
        'foto_keluar',
        'catatan_keluar',
        'lokasi_presensi',
        'face_verified',
        'face_confidence',
        'liveness_passed',
    ];
}


