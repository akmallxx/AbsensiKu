<?php

namespace App\Core;

use CodeIgniter\Database\BaseConnection;

/**
 * Resolves RBAC roles, permissions, and active branch scope for the current session.
 */
class PermissionService
{
    private ?int $cachedUserId = null;

    /** @var list<string> */
    private array $cachedPermissions = [];

    /** @var list<string> */
    private array $cachedRoles = [];

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? \Config\Database::connect();
    }

    public function resetCache(): void
    {
        $this->cachedUserId      = null;
        $this->cachedPermissions = [];
        $this->cachedRoles       = [];
    }

    public function userId(): ?int
    {
        $id = session()->get('user_id');
        if ($id) {
            return (int) $id;
        }

        // Hydrate user_id seamlessly for pre-upgrade sessions that only stored username/role_id
        $username = session()->get('username');
        if (session()->get('logged_in') && is_string($username) && $username !== '' && $this->db->tableExists('mst_users')) {
            $row = $this->db->table('mst_users')->select('id')->where('username', $username)->get()->getRowArray();
            if ($row) {
                session()->set('user_id', (int) $row['id']);
                return (int) $row['id'];
            }
        }

        return null;
    }

    public function pegawaiId(): ?int
    {
        $id = session()->get('id_pegawai');

        return $id ? (int) $id : null;
    }

    /**
     * @return list<string>
     */
    public function roles(): array
    {
        $this->loadForCurrentUser();

        return $this->cachedRoles;
    }

    /**
     * @return list<string>
     */
    public function permissions(): array
    {
        $this->loadForCurrentUser();

        return $this->cachedPermissions;
    }

    public function hasRole(string $roleCode): bool
    {
        return in_array($roleCode, $this->roles(), true);
    }

    public function can(string $permission): bool
    {
        if (! session()->get('logged_in')) {
            return false;
        }

        $this->loadForCurrentUser();

        if (in_array('super_admin', $this->cachedRoles, true)) {
            return true;
        }

        return in_array($permission, $this->cachedPermissions, true);
    }

    /**
     * @param list<string> $permissions
     */
    public function hasAny(array $permissions): bool
    {
        foreach ($permissions as $perm) {
            if ($this->can($perm)) {
                return true;
            }
        }

        return false;
    }

    public function isManagementUser(): bool
    {
        if (! session()->get('logged_in')) {
            return false;
        }

        if (session()->get('role_id') === 'Admin') {
            return true;
        }

        $this->loadForCurrentUser();

        if (in_array('super_admin', $this->cachedRoles, true)) {
            return true;
        }

        foreach ($this->cachedRoles as $roleCode) {
            if ($roleCode !== 'employee') {
                return true;
            }
        }

        foreach ($this->cachedPermissions as $perm) {
            if ($perm === '*' || ! str_starts_with($perm, 'self.')) {
                return true;
            }
        }

        return false;
    }

    public function activeBranchId(): ?int
    {
        $branchId = session()->get('active_branch_id');

        return ($branchId !== null && $branchId !== '' && (int) $branchId > 0)
            ? (int) $branchId
            : null;
    }

    public function setActiveBranchId(?int $branchId): void
    {
        if ($branchId === null || $branchId <= 0) {
            session()->remove('active_branch_id');
        } else {
            session()->set('active_branch_id', $branchId);
        }
    }

    private function loadForCurrentUser(): void
    {
        $userId = $this->userId();
        if ($userId === null) {
            $this->cachedUserId      = null;
            $this->cachedRoles       = [];
            $this->cachedPermissions = [];
            if (session()->get('logged_in')) {
                $this->applyLegacyFallback();
            }
            return;
        }

        if ($this->cachedUserId === $userId) {
            return;
        }

        $this->cachedUserId      = $userId;
        $this->cachedRoles       = [];
        $this->cachedPermissions = [];

        if (! $this->db->tableExists('sys_user_roles')) {
            $this->applyLegacyFallback();
            return;
        }

        $roleRows = $this->db->table('sys_user_roles ur')
            ->select('r.id, r.code')
            ->join('sys_roles r', 'r.id = ur.role_id')
            ->where('ur.user_id', $userId)
            ->get()
            ->getResultArray();

        if ($roleRows === []) {
            $this->applyLegacyFallback();
            return;
        }

        $this->cachedRoles = array_values(array_unique(array_column($roleRows, 'code')));
        $roleIds           = array_map('intval', array_column($roleRows, 'id'));

        $permRows = $this->db->table('sys_role_permissions rp')
            ->select('p.code')
            ->join('sys_permissions p', 'p.id = rp.permission_id')
            ->whereIn('rp.role_id', $roleIds)
            ->get()
            ->getResultArray();

        $this->cachedPermissions = array_values(array_unique(array_column($permRows, 'code')));
    }

    private function applyLegacyFallback(): void
    {
        $legacyRole = (string) session()->get('role_id');
        if ($legacyRole === 'Admin') {
            $this->cachedRoles       = ['super_admin'];
            $this->cachedPermissions = ['*'];
        } elseif ($legacyRole === 'Pegawai') {
            $this->cachedRoles       = ['employee'];
            $this->cachedPermissions = [
                'self.dashboard',
                'self.attendance',
                'self.leave',
                'self.payslip',
                'self.reimbursement',
                'self.profile',
            ];
        }
    }
}
