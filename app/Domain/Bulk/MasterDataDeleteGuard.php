<?php

namespace App\Domain\Bulk;

use App\Enums\InventoryCondition;
use App\Enums\InventoryStatus;

final class MasterDataDeleteGuard
{
    /**
     * Core inventory type codes referenced directly by application validation and UI.
     *
     * @var list<string>
     */
    private const CORE_TYPE_CODES = ['physical', 'digital'];

    /**
     * Partition master data records into deletable IDs and blocked IDs with reasons.
     *
     * @param  list<array{id: int, code?: ?string, name?: ?string, in_use_count?: int, children_count?: int}>  $records
     * @return array{deletable: list<int>, blocked: list<array{id: int, reason: string}>}
     */
    public static function partition(string $resource, array $records): array
    {
        $coreStatusCodes = array_map(static fn (InventoryStatus $c): string => $c->value, InventoryStatus::cases());
        $coreConditionCodes = array_map(static fn (InventoryCondition $c): string => $c->value, InventoryCondition::cases());

        $deletable = [];
        $blocked = [];

        foreach ($records as $record) {
            $id = (int) $record['id'];
            $code = strtolower(trim((string) ($record['code'] ?? '')));
            $inUseCount = (int) ($record['in_use_count'] ?? 0);
            $childrenCount = (int) ($record['children_count'] ?? 0);

            if ($inUseCount > 0) {
                $blocked[] = ['id' => $id, 'reason' => 'Masih digunakan oleh data terkait.'];

                continue;
            }

            if ($resource === 'locations' && $childrenCount > 0) {
                $blocked[] = ['id' => $id, 'reason' => 'Masih memiliki sub-lokasi di bawahnya.'];

                continue;
            }

            if ($resource === 'inventory-types' && in_array($code, self::CORE_TYPE_CODES, true)) {
                $blocked[] = ['id' => $id, 'reason' => 'Kode tipe bawaan sistem tidak dapat dihapus.'];

                continue;
            }

            if ($resource === 'inventory-statuses' && in_array($code, $coreStatusCodes, true)) {
                $blocked[] = ['id' => $id, 'reason' => 'Kode status bawaan sistem tidak dapat dihapus.'];

                continue;
            }

            if ($resource === 'inventory-conditions' && in_array($code, $coreConditionCodes, true)) {
                $blocked[] = ['id' => $id, 'reason' => 'Kode kondisi bawaan sistem tidak dapat dihapus.'];

                continue;
            }

            $deletable[] = $id;
        }

        return [
            'deletable' => $deletable,
            'blocked' => $blocked,
        ];
    }
}
