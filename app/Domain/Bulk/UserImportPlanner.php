<?php

namespace App\Domain\Bulk;

final class UserImportPlanner
{
    /**
     * Plan CSV user imports with strict normalization, duplicate detection, and role guardrails.
     *
     * @param  list<array<string, string>>  $rows
     * @param  array<string, true>  $existingUsernames  Lowercased existing usernames
     * @param  array<string, true>  $existingEmails  Lowercased existing non-null emails
     * @param  list<string>  $availableRoles
     * @param  array<string, int>  $unitLookup  Lowercased unit code/name => unit_id
     * @return array{
     *     valid: list<array{name: string, username: string, email: ?string, nim: ?string, phone: ?string, type: string, position: ?string, unit_id: ?int, role: string}>,
     *     skipped: int,
     *     blocked: int
     * }
     */
    public static function plan(
        array $rows,
        array $existingUsernames,
        array $existingEmails,
        array $availableRoles,
        array $unitLookup,
        bool $actorIsSuperAdmin,
    ): array {
        $seenUsernames = $existingUsernames;
        $seenEmails = $existingEmails;
        $roleSet = array_fill_keys($availableRoles, true);

        $valid = [];
        $skipped = 0;
        $blocked = 0;

        foreach ($rows as $row) {
            $name = trim((string) ($row['name'] ?? ''));
            $username = strtolower(trim((string) ($row['username'] ?? '')));
            $rawEmail = strtolower(trim((string) ($row['email'] ?? '')));
            $email = $rawEmail !== '' ? $rawEmail : null;

            if ($name === '' || mb_strlen($name) > 255 || $username === '' || strlen($username) > 100) {
                $skipped++;

                continue;
            }

            if (isset($seenUsernames[$username])) {
                $skipped++;

                continue;
            }

            if ($email !== null) {
                if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 255 || isset($seenEmails[$email])) {
                    $skipped++;

                    continue;
                }
            }

            $requestedRole = strtolower(trim((string) ($row['role'] ?? '')));
            if ($requestedRole === 'super-admin' && ! $actorIsSuperAdmin) {
                $blocked++;

                continue;
            }

            $role = ($requestedRole !== '' && isset($roleSet[$requestedRole]))
                ? $requestedRole
                : 'staff';

            $unitRef = strtolower(trim((string) ($row['unit_code'] ?? ($row['unit'] ?? ''))));
            $unitId = ($unitRef !== '' && isset($unitLookup[$unitRef])) ? $unitLookup[$unitRef] : null;

            $nim = trim((string) ($row['nim'] ?? ''));
            $phone = trim((string) ($row['phone'] ?? ''));
            $type = trim((string) ($row['type'] ?? ''));
            $position = trim((string) ($row['position'] ?? ''));

            $seenUsernames[$username] = true;
            if ($email !== null) {
                $seenEmails[$email] = true;
            }

            $valid[] = [
                'name' => $name,
                'username' => $username,
                'email' => $email,
                'nim' => $nim !== '' ? mb_substr($nim, 0, 50) : null,
                'phone' => $phone !== '' ? mb_substr($phone, 0, 30) : null,
                'type' => $type !== '' ? mb_substr($type, 0, 50) : 'Staff',
                'position' => $position !== '' ? mb_substr($position, 0, 100) : null,
                'unit_id' => $unitId,
                'role' => $role,
            ];
        }

        return [
            'valid' => $valid,
            'skipped' => $skipped,
            'blocked' => $blocked,
        ];
    }
}
