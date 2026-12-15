<?php

namespace Database\Factories;

use App\Enums\MaintenanceCycle;
use App\Models\MaintenanceSchedule;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaintenanceSchedule>
 */
class MaintenanceScheduleFactory extends Factory
{
    protected $model = MaintenanceSchedule::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'schedule_code' => 'SCH-MNT-'.strtoupper($this->faker->bothify('####??')),
            'title' => 'Perawatan Rutin '.$this->faker->words(3, true),
            'maintenance_type' => 'preventive',
            'frequency' => MaintenanceCycle::Weekly->value,
            'day_of_week' => 1,
            'day_of_month' => null,
            'scheduled_time' => '09:00:00',
            'next_run_at' => now()->addDays(5)->setTime(9, 0),
            'remind_days_before' => 2,
            'overdue_repeat_days' => 2,
            'building_id' => null,
            'campus_location_id' => null,
            'category_filter' => null,
            'pic_user_id' => User::factory(),
            'notify_unit_head' => true,
            'is_active' => true,
            'notes' => null,
        ];
    }

    public function overdue(int $daysAgo = 2): static
    {
        return $this->state(fn (): array => [
            'next_run_at' => now()->subDays($daysAgo)->setTime(9, 0),
        ]);
    }

    public function dueSoon(int $daysAhead = 1): static
    {
        return $this->state(fn (): array => [
            'next_run_at' => now()->addDays($daysAhead)->setTime(9, 0),
        ]);
    }
}
