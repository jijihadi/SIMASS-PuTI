<?php

use App\Enums\MaintenanceCycle;
use Carbon\Carbon;

test('MaintenanceCycle nextDate calculates weekly and biweekly aligned to ISO weekday', function (): void {
    // Monday 2026-12-14 09:00
    $from = Carbon::create(2026, 12, 14, 9, 0, 0);

    $weeklyNext = MaintenanceCycle::Weekly->nextDate($from, dayOfWeek: 3); // Wednesday
    expect($weeklyNext->format('Y-m-d H:i'))->toBe('2026-12-16 09:00');

    $weeklySameDay = MaintenanceCycle::Weekly->nextDate($from, dayOfWeek: 1); // Next Monday
    expect($weeklySameDay->format('Y-m-d H:i'))->toBe('2026-12-21 09:00');

    $biweeklyNext = MaintenanceCycle::Biweekly->nextDate($from, dayOfWeek: 1); // 14 days ahead
    expect($biweeklyNext->format('Y-m-d H:i'))->toBe('2026-12-28 09:00');
});

test('MaintenanceCycle nextDate handles monthly, quarterly, semester, and yearly without day overflow', function (): void {
    $jan31 = Carbon::create(2026, 1, 31, 10, 30, 0);

    $monthly = MaintenanceCycle::Monthly->nextDate($jan31, dayOfMonth: 28);
    expect($monthly->format('Y-m-d H:i'))->toBe('2026-02-28 10:30');

    $monthlyNoOverflow = MaintenanceCycle::Monthly->nextDate($jan31);
    expect($monthlyNoOverflow->format('Y-m-d H:i'))->toBe('2026-02-28 10:30');

    $quarterly = MaintenanceCycle::Quarterly->nextDate($jan31, dayOfMonth: 15);
    expect($quarterly->format('Y-m-d H:i'))->toBe('2026-04-15 10:30');

    $semester = MaintenanceCycle::Semester->nextDate($jan31, dayOfMonth: 10);
    expect($semester->format('Y-m-d H:i'))->toBe('2026-07-10 10:30');

    $yearly = MaintenanceCycle::Yearly->nextDate($jan31, dayOfMonth: 5);
    expect($yearly->format('Y-m-d H:i'))->toBe('2027-01-05 10:30');
});
