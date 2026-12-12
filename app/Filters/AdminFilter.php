<?php

namespace App\Filters;

use App\Core\PermissionService;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AdminFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (! session()->get('logged_in')) {
            session()->setFlashdata('pesan', 'Silakan masuk terlebih dahulu untuk mengakses workspace.');

            return redirect()->to(base_url('login'));
        }

        $permissionService = new PermissionService();
        if (! $permissionService->isManagementUser()) {
            return redirect()->to(base_url('home'));
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
