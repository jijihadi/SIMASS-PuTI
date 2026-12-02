<?php

namespace App\Domain\Bulk;

use Carbon\Carbon;

final class HolidayImportPlanner
{
    /**
     * Validate, normalize, and deduplicate parsed CSV rows for holidays.
     *
     * @param  list<array<string, string>>  $rows
     * @return array{valid: list<array{date: string, name: string, is_national: bool}>, skipped: int}
     */
    public static function plan(array $rows, string $timezone = 'Asia/Jakarta'): array
    {
        $byDate = [];
        $skipped = 0;

        foreach ($rows as $row) {
            $rawDate = trim((string) ($row['date'] ?? ''));
            $name = trim((string) ($row['name'] ?? ''));
            $rawNational = strtolower(trim((string) ($row['is_national'] ?? '1')));

            if ($rawDate === '' || $name === '' || mb_strlen($name) > 255) {
                $skipped++;

                continue;
            }

            try {
                $parsedDate = Carbon::createFromFormat('!Y-m-d', $rawDate, $timezone);
                if (! $parsedDate || $parsedDate->format('Y-m-d') !== $rawDate) {
                    $skipped++;

                    continue;
                }
            } catch (\Throwable) {
                $skipped++;

                continue;
            }

            $isNational = ! in_array($rawNational, ['0', 'false', 'no', 'tidak', 'lokal'], true);

            $byDate[$rawDate] = [
                'date' => $rawDate,
                'name' => $name,
                'is_national' => $isNational,
            ];
        }

        return [
            'valid' => array_values($byDate),
            'skipped' => $skipped,
        ];
    }
}
