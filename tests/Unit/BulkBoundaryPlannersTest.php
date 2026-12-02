<?php

use App\Domain\Bulk\HolidayImportPlanner;
use App\Domain\Bulk\InventoryDeleteGuard;
use App\Domain\Bulk\MasterDataDeleteGuard;
use App\Domain\Bulk\UserBulkActionGuard;
use App\Domain\Bulk\UserImportPlanner;
use App\Support\Csv\CsvTabularReader;

test('CsvTabularReader strips UTF-8 BOM, detects semicolon delimiter, caps rows, and neutralizes formula cells', function () {
    $csv = "\xEF\xBB\xBFName;Code\nUnit A;UA\n\nUnit B;UB\nUnit C;UC\n";
    $parsed = CsvTabularReader::parseString($csv, maxRows: 2);

    expect($parsed['headers'])->toBe(['name', 'code'])
        ->and($parsed['rows'])->toHaveCount(2)
        ->and($parsed['truncated'])->toBeTrue()
        ->and($parsed['rows'][0])->toBe(['name' => 'Unit A', 'code' => 'UA'])
        ->and(CsvTabularReader::sanitizeFormulaCell('=CMD()'))->toBe("'=CMD()")
        ->and(CsvTabularReader::sanitizeFormulaCell('+123'))->toBe("'+123")
        ->and(CsvTabularReader::sanitizeFormulaCell('@SUM(A1)'))->toBe("'@SUM(A1)")
        ->and(CsvTabularReader::sanitizeFormulaCell('Normal Text'))->toBe('Normal Text');
});

test('HolidayImportPlanner enforces strict Y-m-d dates and deduplicates same-file dates', function () {
    $plan = HolidayImportPlanner::plan([
        ['date' => '2026-08-17', 'name' => 'Kemerdekaan Lama', 'is_national' => '1'],
        ['date' => '2026-08-17', 'name' => 'Hari Kemerdekaan RI', 'is_national' => 'ya'],
        ['date' => '2026-02-30', 'name' => 'Tanggal Overflow', 'is_national' => '1'],
        ['date' => '2026-12-26', 'name' => 'Cuti Kampus', 'is_national' => 'tidak'],
        ['date' => '', 'name' => 'Kosong', 'is_national' => '1'],
    ]);

    expect($plan['valid'])->toHaveCount(2)
        ->and($plan['skipped'])->toBe(2)
        ->and($plan['valid'][0])->toBe(['date' => '2026-08-17', 'name' => 'Hari Kemerdekaan RI', 'is_national' => true])
        ->and($plan['valid'][1])->toBe(['date' => '2026-12-26', 'name' => 'Cuti Kampus', 'is_national' => false]);
});

test('UserImportPlanner normalizes case, allows nullable and relay emails, rejects duplicates, and blocks non-super-admin privilege escalation', function () {
    $plan = UserImportPlanner::plan(
        rows: [
            ['name' => 'Apple Relay', 'username' => '  RelayUser ', 'email' => 'Abc+1@privaterelay.appleid.com', 'role' => 'student-staff', 'unit_code' => 'puti'],
            ['name' => 'No Email', 'username' => 'noemail', 'email' => '', 'role' => 'staff', 'unit_code' => ''],
            ['name' => 'Dup Email', 'username' => 'otheruser', 'email' => 'abc+1@privaterelay.appleid.com', 'role' => 'staff'],
            ['name' => 'Escalate', 'username' => 'badadmin', 'email' => 'bad@example.com', 'role' => 'super-admin'],
        ],
        existingUsernames: ['taken' => true],
        existingEmails: [],
        availableRoles: ['super-admin', 'staff', 'student-staff'],
        unitLookup: ['puti' => 7],
        actorIsSuperAdmin: false,
    );

    expect($plan['valid'])->toHaveCount(2)
        ->and($plan['skipped'])->toBe(1)
        ->and($plan['blocked'])->toBe(1)
        ->and($plan['valid'][0]['username'])->toBe('relayuser')
        ->and($plan['valid'][0]['email'])->toBe('abc+1@privaterelay.appleid.com')
        ->and($plan['valid'][0]['unit_id'])->toBe(7)
        ->and($plan['valid'][1]['email'])->toBeNull();
});

test('UserBulkActionGuard preserves at least one active super-admin across an entire batch and blocks self-deletion', function () {
    $partition = UserBulkActionGuard::partition(
        action: 'deactivate',
        actorId: 1,
        actorIsSuperAdmin: true,
        totalActiveSuperAdmins: 2,
        targets: [
            ['id' => 1, 'is_active' => true, 'is_super_admin' => true],
            ['id' => 2, 'is_active' => true, 'is_super_admin' => true],
            ['id' => 3, 'is_active' => true, 'is_super_admin' => false],
        ],
    );

    // Self (1) blocked; super-admin (2) allowed leaving 1 active super-admin (1); staff (3) allowed
    expect($partition['allowed'])->toBe([2, 3])
        ->and(array_column($partition['blocked'], 'id'))->toBe([1]);

    // When only 2 active super-admins exist and actor is a third user (not one of them), batch cannot deactivate both
    $batchAllSupers = UserBulkActionGuard::partition(
        action: 'deactivate',
        actorId: 99,
        actorIsSuperAdmin: true,
        totalActiveSuperAdmins: 2,
        targets: [
            ['id' => 1, 'is_active' => true, 'is_super_admin' => true],
            ['id' => 2, 'is_active' => true, 'is_super_admin' => true],
        ],
    );

    expect($batchAllSupers['allowed'])->toBe([1])
        ->and(array_column($batchAllSupers['blocked'], 'id'))->toBe([2]);
});

test('MasterDataDeleteGuard and InventoryDeleteGuard block in-use, core-enum, and open-ticket records', function () {
    $masterTypes = MasterDataDeleteGuard::partition('inventory-types', [
        ['id' => 1, 'code' => 'physical', 'in_use_count' => 0],
        ['id' => 2, 'code' => 'custom_used', 'in_use_count' => 3],
        ['id' => 3, 'code' => 'custom_free', 'in_use_count' => 0],
    ]);

    expect($masterTypes['deletable'])->toBe([3])
        ->and(array_column($masterTypes['blocked'], 'id'))->toBe([1, 2]);

    $assets = InventoryDeleteGuard::partition([
        ['id' => 10, 'open_tickets_count' => 1, 'active_maintenances_count' => 0],
        ['id' => 11, 'open_tickets_count' => 0, 'active_maintenances_count' => 1],
        ['id' => 12, 'open_tickets_count' => 0, 'active_maintenances_count' => 0],
    ]);

    expect($assets['eligible'])->toBe([12])
        ->and(array_column($assets['blocked'], 'id'))->toBe([10, 11]);
});
