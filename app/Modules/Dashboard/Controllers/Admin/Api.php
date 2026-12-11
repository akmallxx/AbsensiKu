<?php

namespace Modules\Dashboard\Controllers\Admin;

use App\Controllers\BaseController;

class Api extends BaseController
{
    private function renderDoc(string $title, string $view): string
    {
        return view('Modules\Dashboard\Views\admin\api\\' . $view, [
            'title'       => $title,
            'breadcrumbs' => [
                ['label' => 'API & Token', 'url' => base_url('admin/api/tokens')],
                ['label' => $title],
            ],
        ]);
    }

    public function rekap_presensi(): string
    {
        return $this->renderDoc('Dokumentasi API — Rekap Presensi', 'rekap_presensi');
    }

    public function jabatan(): string
    {
        return $this->renderDoc('Dokumentasi API — Jabatan', 'jabatan');
    }

    public function pegawai(): string
    {
        return $this->renderDoc('Dokumentasi API — Pegawai', 'pegawai');
    }

    public function ketidakhadiran(): string
    {
        return $this->renderDoc('Dokumentasi API — Ketidakhadiran', 'ketidakhadiran');
    }

    public function lokasi_presensi(): string
    {
        return $this->renderDoc('Dokumentasi API — Lokasi Presensi', 'lokasi_presensi');
    }
}
