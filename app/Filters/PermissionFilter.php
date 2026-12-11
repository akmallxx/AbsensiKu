<?php

namespace App\Filters;

use App\Core\PermissionService;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Enforces authentication and granular RBAC permissions on protected routes.
 */
class PermissionFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (! session()->get('logged_in')) {
            session()->setFlashdata('pesan', 'Silakan masuk terlebih dahulu untuk melanjutkan.');

            return redirect()->to(base_url('login'));
        }

        if (empty($arguments)) {
            return null;
        }

        $permissionService = new PermissionService();
        if (! $permissionService->hasAny($arguments)) {
            if ($request->isAJAX() || str_contains($request->getHeaderLine('Accept'), 'application/json')) {
                return service('response')
                    ->setStatusCode(403)
                    ->setJSON(['error' => 'Anda tidak memiliki izin untuk mengakses fitur ini.']);
            }

            return service('response')
                ->setStatusCode(403)
                ->setBody(view('errors/html/error_403', [
                    'title'   => 'Akses Ditolak (403)',
                    'message' => 'Akun Anda tidak memiliki izin yang diperlukan untuk membuka halaman ini.',
                ]));
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
