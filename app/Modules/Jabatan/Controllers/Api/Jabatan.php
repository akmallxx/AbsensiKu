<?php

namespace Modules\Jabatan\Controllers\Api;

use App\Core\BaseApiController;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\Jabatan\Models\JabatanModel;

class Jabatan extends BaseApiController
{
    protected $jabatanModel;

    public function __construct()
    {
        $this->jabatanModel = new JabatanModel();
    }

    protected function validateApiKey(): bool
    {
        return parent::validateApiKey();
    }

    public function index()
    {
        if (!$this->validateApiKey()) {
            return $this->failUnauthorized('API key tidak valid');
        }

        $data = $this->jabatanModel->findAll();
        return $this->respond($data, 200);
    }

    public function show($id = null)
    {
        if (!$this->validateApiKey()) {
            return $this->failUnauthorized('API key tidak valid');
        }

        $data = $this->jabatanModel->find($id);
        if (!$data) {
            return $this->failNotFound('Jabatan tidak ditemukan');
        }
        return $this->respond($data, 200);
    }

    public function create()
    {
        if (!$this->validateApiKey()) {
            return $this->failUnauthorized('API key tidak valid');
        }

        // Ambil data dari parameter URL
        $jabatan = $this->request->getVar('jabatan');

        // Validasi input
        if (!$jabatan) {
            return $this->failValidationErrors(['jabatan' => 'Jabatan is required']);
        }

        // Simpan data
        $data = [
            'jabatan' => $jabatan
        ];

        if (!$this->jabatanModel->save($data)) {
            log_message('error', 'Failed to save data to database.');
            return $this->fail('Failed to save the job position.');
        }

        log_message('info', 'Jabatan berhasil ditambahkan.');
        return $this->respondCreated(['message' => 'Jabatan berhasil ditambahkan.']);
    }

    public function update($id = null)
    {
        if (!$this->validateApiKey()) {
            return $this->failUnauthorized('API key tidak valid');
        }

        // Ambil data dari parameter URL
        $jabatan = $this->request->getVar('jabatan');

        // Validasi input
        if (!$jabatan) {
            return $this->failValidationErrors(['jabatan' => 'Jabatan is required']);
        }

        // Ambil data jabatan yang ada
        $existingJabatan = $this->jabatanModel->find($id);
        if (!$existingJabatan) {
            return $this->failNotFound('Jabatan tidak ditemukan');
        }

        // Hanya perbarui jabatan, id tetap tidak berubah
        $data = [
            'jabatan' => $jabatan
        ];
        $this->jabatanModel->update($id, $data);
        return $this->respond(['message' => 'Jabatan berhasil diperbarui.']);
    }

    public function delete($id = null)
    {
        if (!$this->validateApiKey()) {
            return $this->failUnauthorized('API key tidak valid');
        }

        $jabatan = $this->jabatanModel->find($id);
        if (!$jabatan) {
            return $this->failNotFound('Jabatan tidak ditemukan');
        }

        $this->jabatanModel->delete($id);
        return $this->respondDeleted(['message' => 'Jabatan berhasil dihapus.']);
    }
}


