<?php

namespace Modules\System\Controllers\Admin;

use App\Controllers\BaseController;
use App\Core\AuditService;

class SystemAdmin extends BaseController
{
    public function roles()
    {
        $db    = \Config\Database::connect();
        $roles = $db->table('sys_roles')->orderBy('id', 'ASC')->get()->getResultArray();
        $perms = $db->table('sys_permissions')->orderBy('module', 'ASC')->orderBy('code', 'ASC')->get()->getResultArray();

        $rpRows = $db->table('sys_role_permissions')->get()->getResultArray();
        $rolePermMap = [];
        foreach ($rpRows as $rp) {
            $rolePermMap[(int) $rp['role_id']][] = (int) $rp['permission_id'];
        }

        $auditLogs = $db->table('sys_audit_logs')
            ->orderBy('id', 'DESC')
            ->limit(60)
            ->get()
            ->getResultArray();

        return view('Modules\System\Views\roles', [
            'title'       => 'Role, Hak Akses & Audit Log',
            'subtitle'    => 'Konfigurasi izin RBAC per role dan jejak aktivitas sistem.',
            'roles'       => $roles,
            'permissions' => $perms,
            'rolePermMap' => $rolePermMap,
            'auditLogs'   => $auditLogs,
        ]);
    }

    public function updateRolePermissions()
    {
        $db      = \Config\Database::connect();
        $roleId  = (int) $this->request->getPost('role_id');
        $permIds = $this->request->getPost('permission_ids') ?: [];

        $role = $db->table('sys_roles')->where('id', $roleId)->get()->getRowArray();
        if (! $role) {
            return redirect()->back()->with('error', 'Role tidak ditemukan.');
        }

        $db->transStart();
        $db->table('sys_role_permissions')->where('role_id', $roleId)->delete();
        if (is_array($permIds)) {
            foreach ($permIds as $pid) {
                if ((int) $pid > 0) {
                    $db->table('sys_role_permissions')->insert([
                        'role_id'       => $roleId,
                        'permission_id' => (int) $pid,
                    ]);
                }
            }
        }
        $db->transComplete();

        erp_permission()->resetCache();
        AuditService::log('update', 'sys_role_permissions', $roleId, 'Perbarui izin role ' . $role['name']);

        return redirect()->to(base_url('admin/system/roles'))->with('success', 'Izin role ' . $role['name'] . ' berhasil diperbarui.');
    }

    public function tokens()
    {
        $db     = \Config\Database::connect();
        $tokens = $db->table('sys_api_tokens t')
            ->select('t.*, u.username')
            ->join('mst_users u', 'u.id = t.user_id', 'left')
            ->orderBy('t.id', 'DESC')
            ->get()
            ->getResultArray();

        return view('Modules\System\Views\tokens', [
            'title'         => 'API v2 & Token Akses',
            'subtitle'      => 'Kelola Bearer token integrasi eksternal dan referensi endpoint REST API.',
            'tokens'        => $tokens,
            'createdToken'  => session()->getFlashdata('new_plain_token'),
        ]);
    }

    public function createToken()
    {
        $db    = \Config\Database::connect();
        $name  = trim((string) $this->request->getPost('name'));
        $days  = (int) ($this->request->getPost('expires_days') ?: 90);
        $plain = 'ak_erp_' . bin2hex(random_bytes(20));
        $hash  = hash('sha256', $plain);

        $db->table('sys_api_tokens')->insert([
            'user_id'      => (int) session()->get('user_id'),
            'name'         => $name !== '' ? $name : 'API Integration Token',
            'token_prefix' => substr($plain, 0, 14),
            'token_hash'   => $hash,
            'abilities'    => json_encode(['*']),
            'expires_at'   => date('Y-m-d H:i:s', strtotime("+{$days} days")),
            'created_at'   => date('Y-m-d H:i:s'),
        ]);

        AuditService::log('create', 'sys_api_tokens', $db->insertID(), 'Buat API token: ' . $name);

        return redirect()->to(base_url('admin/api/tokens'))
            ->with('success', 'API token baru berhasil dibuat. Salin token sekarang karena tidak akan ditampilkan lagi.')
            ->with('new_plain_token', $plain);
    }

    public function revokeToken($id)
    {
        $db = \Config\Database::connect();
        $db->table('sys_api_tokens')->where('id', (int) $id)->update([
            'revoked_at' => date('Y-m-d H:i:s'),
        ]);
        AuditService::log('delete', 'sys_api_tokens', $id, 'Cabut API token #' . $id);

        return redirect()->to(base_url('admin/api/tokens'))->with('success', 'API token berhasil dicabut.');
    }
}
