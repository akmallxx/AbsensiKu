<?php

namespace Modules\Dashboard\Controllers;

use App\Controllers\BaseController;
use App\Core\PermissionService;

class Home extends BaseController
{
    public function index()
    {
        if (session()->get('logged_in')) {
            return redirect()->to((new PermissionService())->isManagementUser() ? base_url('admin/home') : base_url('home'));
        }

        return view('Modules\Auth\Views\login');
    }

    public function switchBranch()
    {
        if (! session()->get('logged_in')) {
            return redirect()->to(base_url('login'));
        }

        $branchId = (int) $this->request->getPost('branch_id');
        (new PermissionService())->setActiveBranchId($branchId > 0 ? $branchId : null);

        $redirectTo = $this->request->getServer('HTTP_REFERER') ?: base_url('admin/home');

        return redirect()->to($redirectTo)->with('success', $branchId > 0 ? 'Cabang aktif diperbarui.' : 'Menampilkan seluruh cabang.');
    }
}
