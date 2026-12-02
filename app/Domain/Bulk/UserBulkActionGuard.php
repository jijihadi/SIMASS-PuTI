<?php

namespace App\Domain\Bulk;

final class UserBulkActionGuard
{
    /**
     * Partition selected user targets into allowed and blocked IDs across the whole batch.
     *
     * @param  'activate'|'deactivate'|'assign_unit'|'delete'  $action
     * @param  list<array{id: int, is_active: bool, is_super_admin: bool}>  $targets
     * @return array{allowed: list<int>, blocked: list<array{id: int, reason: string}>}
     */
    public static function partition(
        string $action,
        int $actorId,
        bool $actorIsSuperAdmin,
        int $totalActiveSuperAdmins,
        array $targets,
    ): array {
        $allowed = [];
        $blocked = [];
        $remainingActiveSuperAdmins = $totalActiveSuperAdmins;

        foreach ($targets as $target) {
            $id = (int) $target['id'];
            $isActive = (bool) $target['is_active'];
            $isSuperAdmin = (bool) $target['is_super_admin'];

            if ($isSuperAdmin && ! $actorIsSuperAdmin) {
                $blocked[] = ['id' => $id, 'reason' => 'Hanya super-admin yang dapat mengubah akun super-admin.'];

                continue;
            }

            if (in_array($action, ['deactivate', 'delete'], true) && $id === $actorId) {
                $blocked[] = ['id' => $id, 'reason' => 'Tidak dapat menonaktifkan atau menghapus akun sendiri.'];

                continue;
            }

            if (in_array($action, ['deactivate', 'delete'], true) && $isSuperAdmin && $isActive) {
                if ($remainingActiveSuperAdmins <= 1) {
                    $blocked[] = ['id' => $id, 'reason' => 'Minimal satu akun super-admin aktif harus tetap dipertahankan.'];

                    continue;
                }
                $remainingActiveSuperAdmins--;
            }

            $allowed[] = $id;
        }

        return [
            'allowed' => $allowed,
            'blocked' => $blocked,
        ];
    }
}
