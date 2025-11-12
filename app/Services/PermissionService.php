<?php

namespace App\Services;

final class PermissionService
{
    public function __construct(private \PDO $db) {}

    public function userPermissions(int $uid): array
    {
        $sql = "
            SELECT p.name
            FROM users u
            JOIN roles r ON r.id = u.role_id
            JOIN role_permissions rp ON rp.role_id = r.id
            JOIN permissions p ON p.id = rp.permission_id
            WHERE u.id = :uid
        ";
        $st = $this->db->prepare($sql);
        $st->execute(['uid'=>$uid]);
        return array_column($st->fetchAll(), 'name');
    }

    public function has(int $uid, string $permission): bool
    {
        $perms = $this->userPermissions($uid);
        return in_array($permission, $perms, true);
    }
}
