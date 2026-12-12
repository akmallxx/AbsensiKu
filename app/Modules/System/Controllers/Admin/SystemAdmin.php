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

        $rpRows      = $db->table('sys_role_permissions')->get()->getResultArray();
        $rolePermMap = [];
        foreach ($rpRows as $rp) {
            $rolePermMap[(int) $rp['role_id']][] = (int) $rp['permission_id'];
        }

        $permsByModule = [];
        foreach ($perms as $p) {
            $mod                   = (string) ($p['module'] ?: 'Lainnya');
            $permsByModule[$mod][] = $p;
        }

        $roleUserCounts = [];
        if ($db->tableExists('sys_user_roles')) {
            foreach ($db->table('sys_user_roles')->select('role_id, COUNT(*) as total')->groupBy('role_id')->get()->getResultArray() as $uc) {
                $roleUserCounts[(int) $uc['role_id']] = (int) $uc['total'];
            }
        }

        $auditLogs = $db->table('sys_audit_logs')
            ->orderBy('id', 'DESC')
            ->limit(60)
            ->get()
            ->getResultArray();

        return view('Modules\System\Views\roles', [
            'title'          => 'Role, Hak Akses & Audit Log',
            'subtitle'       => 'Konfigurasi izin RBAC per modul, role kustom, dan jejak aktivitas sistem.',
            'roles'          => $roles,
            'permissions'    => $perms,
            'permsByModule'  => $permsByModule,
            'rolePermMap'    => $rolePermMap,
            'roleUserCounts' => $roleUserCounts,
            'auditLogs'      => $auditLogs,
        ]);
    }

    public function createRole()
    {
        $db   = \Config\Database::connect();
        $name = trim((string) $this->request->getPost('name'));
        $raw  = trim((string) $this->request->getPost('code'));
        $code = strtolower(preg_replace('/[^a-zA-Z0-9_]+/', '_', $raw !== '' ? $raw : $name));
        $code = trim($code, '_');
        $desc = trim((string) $this->request->getPost('description'));

        if ($name === '' || $code === '') {
            return redirect()->to(base_url('admin/system/roles'))->with('error', 'Nama dan kode role wajib diisi.');
        }

        if ($db->table('sys_roles')->where('code', $code)->get()->getRowArray()) {
            return redirect()->to(base_url('admin/system/roles'))->with('error', "Kode role '{$code}' sudah digunakan.");
        }

        $now = date('Y-m-d H:i:s');
        $db->table('sys_roles')->insert([
            'code'        => $code,
            'name'        => $name,
            'description' => $desc,
            'is_system'   => 0,
            'created_at'  => $now,
            'updated_at'  => $now,
        ]);
        $roleId = (int) $db->insertID();

        $permIds = $this->request->getPost('permission_ids') ?: [];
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

        AuditService::log('create', 'sys_roles', $roleId, "Buat role kustom {$name} ({$code})");

        return redirect()->to(base_url('admin/system/roles'))->with('success', "Role '{$name}' berhasil dibuat.");
    }

    public function deleteRole($id)
    {
        $db   = \Config\Database::connect();
        $role = $db->table('sys_roles')->where('id', (int) $id)->get()->getRowArray();

        if (! $role) {
            return redirect()->to(base_url('admin/system/roles'))->with('error', 'Role tidak ditemukan.');
        }
        if (! empty($role['is_system'])) {
            return redirect()->to(base_url('admin/system/roles'))->with('error', 'Role bawaan sistem tidak dapat dihapus.');
        }

        $db->transStart();
        $db->table('sys_role_permissions')->where('role_id', (int) $id)->delete();
        $db->table('sys_user_roles')->where('role_id', (int) $id)->delete();
        $db->table('sys_roles')->where('id', (int) $id)->delete();
        $db->transComplete();

        erp_permission()->resetCache();
        AuditService::log('delete', 'sys_roles', $id, 'Hapus role kustom ' . $role['name']);

        return redirect()->to(base_url('admin/system/roles'))->with('success', 'Role berhasil dihapus.');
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
