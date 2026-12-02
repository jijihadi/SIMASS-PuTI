<?php

namespace App\Domain\Bulk;

final class InventoryDeleteGuard
{
    /**
     * Partition inventory items into eligible and blocked IDs for bulk retire/delete.
     *
     * @param  list<array{id: int, open_tickets_count: int, active_maintenances_count: int}>  $items
     * @return array{eligible: list<int>, blocked: list<array{id: int, reason: string}>}
     */
    public static function partition(array $items): array
    {
        $eligible = [];
        $blocked = [];

        foreach ($items as $item) {
            $id = (int) $item['id'];
            $openTickets = (int) ($item['open_tickets_count'] ?? 0);
            $activeMaint = (int) ($item['active_maintenances_count'] ?? 0);

            if ($openTickets > 0) {
                $blocked[] = ['id' => $id, 'reason' => 'Aset masih terikat pada tiket aktif.'];

                continue;
            }

            if ($activeMaint > 0) {
                $blocked[] = ['id' => $id, 'reason' => 'Aset sedang dalam pemeliharaan aktif.'];

                continue;
            }

            $eligible[] = $id;
        }

        return [
            'eligible' => $eligible,
            'blocked' => $blocked,
        ];
    }
}
