<?php

use App\Enums\InventoryCondition;
use App\Enums\InventoryStatus;
use App\Enums\MaintenanceCycle;
use App\Enums\MaintenanceStatus;
use App\Events\UserNotificationBroadcasted;
use App\Models\BulkMaintenanceBatch;
use App\Models\CampusLocation;
use App\Models\InventoryItem;
use App\Models\InventoryMaintenance;
use App\Models\MaintenanceSchedule;
use App\Models\Unit;
use App\Models\User;
use App\Services\MaintenanceReminderService;
use Illuminate\Support\Facades\Event;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** @var TestCase $this */
beforeEach(function (): void {
    Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'unit-head', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'staff', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'student-staff', 'guard_name' => 'web']);

    foreach (['view-inventory', 'manage-inventory', 'manage-maintenance'] as $perm) {
        Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
    }
});

test('staff with manage-maintenance can create, update, toggle, and delete a routine schedule while unauthorized users receive 403', function (): void {
    $staff = User::factory()->create(['is_active' => true, 'type' => 'Staf']);
    $staff->assignRole('staff');
    $staff->givePermissionTo('manage-maintenance');

    $student = User::factory()->create(['is_active' => true, 'type' => 'Mahasiswa']);
    $guestRole = Role::firstOrCreate(['name' => 'user', 'guard_name' => 'web']);
    $student->assignRole($guestRole);

    $this->actingAs($student)
        ->post(route('inventory.schedules.store'), [
            'title' => 'Unauthorized Schedule',
            'maintenance_type' => 'preventive',
            'frequency' => 'weekly',
            'scheduled_time' => '09:00',
            'remind_days_before' => 2,
            'overdue_repeat_days' => 2,
            'pic_user_id' => $staff->id,
        ])
        ->assertForbidden();

    $this->actingAs($staff)
        ->post(route('inventory.schedules.store'), [
            'title' => 'Pembersihan PC Lab 1',
            'maintenance_type' => 'preventive',
            'frequency' => MaintenanceCycle::Biweekly->value,
            'day_of_week' => 3,
            'scheduled_time' => '08:30',
            'remind_days_before' => 2,
            'overdue_repeat_days' => 3,
            'pic_user_id' => $staff->id,
            'notify_unit_head' => '1',
        ])
        ->assertRedirect(route('inventory.maintenances.index', ['tab' => 'schedules']));

    $schedule = MaintenanceSchedule::first();
    expect($schedule)->not->toBeNull()
        ->and($schedule->title)->toBe('Pembersihan PC Lab 1')
        ->and($schedule->frequency)->toBe('biweekly')
        ->and($schedule->day_of_week)->toBe(3)
        ->and($schedule->notify_unit_head)->toBeTrue()
        ->and($schedule->is_active)->toBeTrue();

    $this->actingAs($staff)
        ->put(route('inventory.schedules.update', $schedule), [
            'title' => 'Pembersihan PC Lab 1 Revisi',
            'maintenance_type' => 'inspection',
            'frequency' => MaintenanceCycle::Weekly->value,
            'day_of_week' => 5,
            'scheduled_time' => '10:00',
            'remind_days_before' => 1,
            'overdue_repeat_days' => 2,
            'pic_user_id' => $staff->id,
            'notify_unit_head' => '1',
        ])
        ->assertRedirect(route('inventory.maintenances.index', ['tab' => 'schedules']));

    expect($schedule->fresh()->title)->toBe('Pembersihan PC Lab 1 Revisi')
        ->and($schedule->fresh()->frequency)->toBe('weekly');

    $this->actingAs($staff)
        ->patch(route('inventory.schedules.toggle', $schedule))
        ->assertRedirect();
    expect($schedule->fresh()->is_active)->toBeFalse();

    $this->actingAs($staff)
        ->delete(route('inventory.schedules.destroy', $schedule))
        ->assertRedirect();
    expect(MaintenanceSchedule::find($schedule->id))->toBeNull();
});

test('reminder command notifies assigned PIC and unit-head only, respects cooldowns, and deduplicates overlapping roles', function (): void {
    Event::fake([UserNotificationBroadcasted::class]);

    $unit = Unit::create(['name' => 'Infrastruktur IT', 'code' => 'INFRA', 'is_active' => true]);

    $pic = User::factory()->create(['is_active' => true, 'unit_id' => $unit->id, 'type' => 'Staf']);
    $pic->assignRole('staff');

    $unitHead = User::factory()->create(['is_active' => true, 'unit_id' => $unit->id, 'type' => 'Staf']);
    $unitHead->assignRole('unit-head');

    $otherStaff = User::factory()->create(['is_active' => true, 'unit_id' => $unit->id, 'type' => 'Staf']);
    $otherStaff->assignRole('staff');

    $dueSoonSchedule = MaintenanceSchedule::factory()->dueSoon(1)->create([
        'title' => 'Inspeksi Switch Lantai 2',
        'pic_user_id' => $pic->id,
        'remind_days_before' => 2,
        'notify_unit_head' => true,
    ]);

    $this->artisan('inventory:check-maintenance-reminders')->assertSuccessful();

    expect($pic->notifications()->count())->toBe(1)
        ->and($unitHead->notifications()->count())->toBe(1)
        ->and($otherStaff->notifications()->count())->toBe(0)
        ->and($pic->notifications()->first()->data['severity'])->toBe('warning');

    // Second run on the same cycle does not duplicate upcoming alert
    $this->artisan('inventory:check-maintenance-reminders')->assertSuccessful();
    expect($pic->notifications()->count())->toBe(1);

    // Move schedule to overdue and verify urgent alerts fire to PIC + unit-head
    $dueSoonSchedule->update(['next_run_at' => now()->subDays(2)]);

    $this->artisan('inventory:check-maintenance-reminders')->assertSuccessful();
    $severities = $pic->notifications()->get()->pluck('data.severity')->all();
    expect($pic->notifications()->count())->toBe(2)
        ->and($unitHead->notifications()->count())->toBe(2)
        ->and($severities)->toContain('urgent');

    // Repeat overdue cooldown prevents immediate re-notification
    $this->artisan('inventory:check-maintenance-reminders')->assertSuccessful();
    expect($pic->notifications()->count())->toBe(2);

    // After overdue_repeat_days elapses, overdue reminder repeats
    $service = app(MaintenanceReminderService::class);
    $service->processDueSchedules(now()->addDays(3));
    expect($pic->notifications()->count())->toBe(3)
        ->and($unitHead->notifications()->count())->toBe(3);
});

test('overdue banner renders only for assigned PIC and unit-head, and clears after batch completion', function (): void {
    Event::fake([UserNotificationBroadcasted::class]);

    $unit = Unit::create(['name' => 'Lab Komputer', 'code' => 'LAB', 'is_active' => true]);

    $pic = User::factory()->create(['is_active' => true, 'unit_id' => $unit->id, 'type' => 'Staf']);
    $pic->assignRole('staff');
    $pic->givePermissionTo(['view-inventory', 'manage-maintenance']);

    $unitHead = User::factory()->create(['is_active' => true, 'unit_id' => $unit->id, 'type' => 'Staf']);
    $unitHead->assignRole('unit-head');
    $unitHead->givePermissionTo(['view-inventory', 'manage-maintenance']);

    $unrelatedStaff = User::factory()->create(['is_active' => true, 'unit_id' => $unit->id, 'type' => 'Staf']);
    $unrelatedStaff->assignRole('staff');
    $unrelatedStaff->givePermissionTo(['view-inventory', 'manage-maintenance']);

    $room = CampusLocation::create(['type' => 'room', 'name' => 'Lab Komputer 1', 'code' => 'LAB1']);

    $item = InventoryItem::factory()->create([
        'campus_location_id' => $room->id,
        'condition' => InventoryCondition::Good->value,
        'status' => InventoryStatus::InUse->value,
        'maintenance_cycle' => MaintenanceCycle::Weekly->value,
        'next_maintenance_date' => now()->subDay()->toDateString(),
    ]);

    $schedule = MaintenanceSchedule::factory()->overdue(2)->create([
        'title' => 'Cek Rutin Mingguan Lab 1',
        'frequency' => MaintenanceCycle::Weekly->value,
        'day_of_week' => 1,
        'campus_location_id' => $room->id,
        'pic_user_id' => $pic->id,
        'notify_unit_head' => true,
    ]);

    $this->artisan('inventory:check-maintenance-reminders')->assertSuccessful();
    expect($pic->unreadNotifications()->count())->toBe(1);

    // PIC and unit-head see the overdue banner; unrelated staff does not
    $this->actingAs($pic)
        ->get(route('portal'))
        ->assertOk()
        ->assertSee('data-maintenance-overdue-banner', false)
        ->assertSee('Cek Rutin Mingguan Lab 1');

    $this->actingAs($unitHead)
        ->get(route('inventory.maintenances.index', ['tab' => 'schedules']))
        ->assertOk()
        ->assertSee('data-maintenance-overdue-banner', false);

    $this->actingAs($unrelatedStaff)
        ->get(route('portal'))
        ->assertOk()
        ->assertDontSee('data-maintenance-overdue-banner', false);

    // Starting the schedule creates a linked BulkMaintenanceBatch; clicking twice reuses the same batch
    $this->actingAs($pic)
        ->post(route('inventory.schedules.start', $schedule))
        ->assertRedirect();

    $batch = BulkMaintenanceBatch::where('maintenance_schedule_id', $schedule->id)->first();
    expect($batch)->not->toBeNull()
        ->and($batch->status)->toBe(MaintenanceStatus::InProgress->value)
        ->and($batch->maintenances()->count())->toBe(1);

    $this->actingAs($pic)
        ->post(route('inventory.schedules.start', $schedule))
        ->assertRedirect(route('inventory.bulk.show', $batch));

    expect(BulkMaintenanceBatch::where('maintenance_schedule_id', $schedule->id)->count())->toBe(1);

    // Completing the batch advances schedule next_run_at, rolls item next_maintenance_date, marks overdue alert read, and hides banner
    $maintenanceRecord = $batch->maintenances()->first();
    $this->actingAs($pic)
        ->patch(route('inventory.bulk.complete', $batch), [
            'outcomes' => [
                $maintenanceRecord->id => [
                    'result_condition' => InventoryCondition::Good->value,
                    'action_notes' => 'Normal dan bersih.',
                ],
            ],
        ])
        ->assertRedirect(route('inventory.bulk.show', $batch));

    $schedule->refresh();
    $item->refresh();

    expect($schedule->next_run_at->isFuture())->toBeTrue()
        ->and($schedule->last_completed_at)->not->toBeNull()
        ->and($item->next_maintenance_date->isFuture())->toBeTrue()
        ->and($pic->unreadNotifications()->count())->toBe(0);

    $this->actingAs($pic)
        ->get(route('portal'))
        ->assertOk()
        ->assertDontSee('data-maintenance-overdue-banner', false);
});

test('maintenance index supports search filtering and partial fragment responses', function () {
    $staff = User::factory()->create(['is_active' => true]);
    $staff->assignRole('staff');
    $staff->givePermissionTo(['view-inventory', 'manage-maintenance']);

    $item = InventoryItem::create([
        'asset_code' => 'INV-MNT-SEARCH-01',
        'name' => 'Switch Core Rack A',
        'asset_type' => 'physical',
        'category' => 'Jaringan & Switch',
        'status' => 'active',
        'condition' => InventoryCondition::Good->value,
        'created_by' => $staff->id,
    ]);

    InventoryMaintenance::create([
        'maintenance_code' => 'MNT-FRAG-900',
        'inventory_item_id' => $item->id,
        'performed_by' => $staff->id,
        'type' => 'preventive',
        'status' => MaintenanceStatus::Completed->value,
        'title' => 'Kalibrasi SFP Fiber Rack A',
    ]);

    $this->actingAs($staff)
        ->get(route('inventory.maintenances.index', ['partial' => 1, 'search' => 'Kalibrasi SFP']))
        ->assertOk()
        ->assertSee('data-maintenance-single-list', false)
        ->assertSee('MNT-FRAG-900')
        ->assertDontSee('<!DOCTYPE html>', false);
});
