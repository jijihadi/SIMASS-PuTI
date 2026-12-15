<?php

namespace App\Http\Controllers\Inventory;

use App\Enums\InventoryCondition;
use App\Enums\MaintenanceCycle;
use App\Enums\MaintenanceStatus;
use App\Http\Controllers\Controller;
use App\Models\BulkMaintenanceBatch;
use App\Models\InventoryMaintenance;
use App\Models\MaintenanceSchedule;
use App\Services\MaintenanceReminderService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MaintenanceScheduleController extends Controller
{
    public function __construct(
        public MaintenanceReminderService $reminderService
    ) {}

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateSchedule($request);
        $nextRunAt = $this->resolveNextRunAt($validated);

        $schedule = MaintenanceSchedule::create([
            'schedule_code' => MaintenanceSchedule::generateScheduleCode(),
            'title' => $validated['title'],
            'maintenance_type' => $validated['maintenance_type'],
            'frequency' => $validated['frequency'],
            'day_of_week' => $validated['day_of_week'] ?? null,
            'day_of_month' => $validated['day_of_month'] ?? null,
            'scheduled_time' => $validated['scheduled_time'].':00',
            'next_run_at' => $nextRunAt,
            'remind_days_before' => (int) $validated['remind_days_before'],
            'overdue_repeat_days' => (int) $validated['overdue_repeat_days'],
            'building_id' => $validated['building_id'] ?? null,
            'campus_location_id' => $validated['campus_location_id'] ?? null,
            'category_filter' => $validated['category_filter'] ?? null,
            'pic_user_id' => (int) $validated['pic_user_id'],
            'notify_unit_head' => $request->boolean('notify_unit_head', true),
            'is_active' => true,
            'created_by' => Auth::id(),
            'notes' => $validated['notes'] ?? null,
        ]);

        return redirect()
            ->route('inventory.maintenances.index', ['tab' => 'schedules'])
            ->with('success', "Jadwal rutin {$schedule->schedule_code} ({$schedule->title}) berhasil dibuat.");
    }

    public function update(Request $request, MaintenanceSchedule $schedule): RedirectResponse
    {
        $validated = $this->validateSchedule($request);
        $nextRunAt = $this->resolveNextRunAt($validated, $schedule);

        $updates = [
            'title' => $validated['title'],
            'maintenance_type' => $validated['maintenance_type'],
            'frequency' => $validated['frequency'],
            'day_of_week' => $validated['day_of_week'] ?? null,
            'day_of_month' => $validated['day_of_month'] ?? null,
            'scheduled_time' => $validated['scheduled_time'].':00',
            'next_run_at' => $nextRunAt,
            'remind_days_before' => (int) $validated['remind_days_before'],
            'overdue_repeat_days' => (int) $validated['overdue_repeat_days'],
            'building_id' => $validated['building_id'] ?? null,
            'campus_location_id' => $validated['campus_location_id'] ?? null,
            'category_filter' => $validated['category_filter'] ?? null,
            'pic_user_id' => (int) $validated['pic_user_id'],
            'notify_unit_head' => $request->boolean('notify_unit_head', true),
            'notes' => $validated['notes'] ?? null,
        ];

        if ($nextRunAt->isFuture()) {
            $updates['last_reminded_at'] = null;
            $updates['last_overdue_notified_at'] = null;
        }

        $schedule->update($updates);

        return redirect()
            ->route('inventory.maintenances.index', ['tab' => 'schedules'])
            ->with('success', "Jadwal rutin {$schedule->schedule_code} berhasil diperbarui.");
    }

    public function toggle(MaintenanceSchedule $schedule): RedirectResponse
    {
        $schedule->update(['is_active' => ! $schedule->is_active]);
        $state = $schedule->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('inventory.maintenances.index', ['tab' => 'schedules'])
            ->with('success', "Jadwal {$schedule->schedule_code} berhasil {$state}.");
    }

    public function destroy(MaintenanceSchedule $schedule): RedirectResponse
    {
        $code = $schedule->schedule_code;
        $schedule->delete();

        return redirect()
            ->route('inventory.maintenances.index', ['tab' => 'schedules'])
            ->with('success', "Jadwal {$code} berhasil dihapus.");
    }

    public function start(MaintenanceSchedule $schedule): RedirectResponse
    {
        $outcome = DB::transaction(function () use ($schedule): array {
            /** @var MaintenanceSchedule $locked */
            $locked = MaintenanceSchedule::query()->whereKey($schedule->id)->lockForUpdate()->firstOrFail();

            $existing = $locked->activeBatch();
            if ($existing) {
                return ['status' => 'reused', 'batch' => $existing];
            }

            $items = $locked->matchingItemsQuery()->get();
            if ($items->isEmpty()) {
                return ['status' => 'empty', 'batch' => null];
            }

            $now = now();
            $batch = BulkMaintenanceBatch::create([
                'batch_code' => BulkMaintenanceBatch::generateBatchCode(),
                'title' => "{$locked->title} ({$locked->schedule_code})",
                'maintenance_type' => $locked->maintenance_type,
                'campus_location_id' => $locked->campus_location_id ?? $locked->building_id,
                'category_filter' => $locked->category_filter,
                'status' => MaintenanceStatus::InProgress->value,
                'scheduled_at' => $now,
                'performed_by' => Auth::id(),
                'maintenance_schedule_id' => $locked->id,
                'notes' => $locked->notes,
            ]);

            foreach ($items as $item) {
                $oldState = [
                    'location' => $item->display_location,
                    'status' => $item->status,
                    'condition' => $item->condition,
                ];

                $item->update([
                    'condition' => InventoryCondition::Maintenance->value,
                ]);

                $item->recordHistory(
                    changeType: 'maintenance',
                    oldState: $oldState,
                    notes: "Masuk ke penugasan terjadwal {$locked->schedule_code} ({$batch->batch_code}).",
                    userId: Auth::id(),
                );

                InventoryMaintenance::create([
                    'maintenance_code' => InventoryMaintenance::generateMaintenanceCode(),
                    'inventory_item_id' => $item->id,
                    'bulk_batch_id' => $batch->id,
                    'type' => $locked->maintenance_type,
                    'status' => MaintenanceStatus::InProgress->value,
                    'performed_by' => Auth::id(),
                    'title' => "{$locked->title} - {$item->name}",
                    'action_notes' => $locked->notes,
                    'started_at' => $now,
                ]);
            }

            $locked->update(['last_batch_id' => $batch->id]);

            return ['status' => 'created', 'batch' => $batch, 'count' => $items->count()];
        });

        if ($outcome['status'] === 'empty') {
            return redirect()
                ->route('inventory.maintenances.index', ['tab' => 'schedules'])
                ->with('warning', "Tidak ada aset aktif yang cocok dengan filter jadwal {$schedule->schedule_code}.");
        }

        /** @var BulkMaintenanceBatch $batch */
        $batch = $outcome['batch'];

        if ($outcome['status'] === 'reused') {
            return redirect()
                ->route('inventory.bulk.show', $batch)
                ->with('info', "Membuka batch berjalan {$batch->batch_code} untuk jadwal {$schedule->schedule_code}.");
        }

        return redirect()
            ->route('inventory.bulk.show', $batch)
            ->with('success', "Batch {$batch->batch_code} ({$outcome['count']} aset) dari jadwal {$schedule->schedule_code} dimulai.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateSchedule(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'maintenance_type' => ['required', 'in:preventive,inspection'],
            'frequency' => ['required', 'string', Rule::enum(MaintenanceCycle::class)],
            'day_of_week' => ['nullable', 'integer', 'between:1,7'],
            'day_of_month' => ['nullable', 'integer', 'between:1,28'],
            'scheduled_time' => ['required', 'date_format:H:i'],
            'next_run_at' => ['nullable', 'date'],
            'remind_days_before' => ['required', 'integer', 'between:0,14'],
            'overdue_repeat_days' => ['required', 'integer', 'between:1,14'],
            'building_id' => ['nullable', 'exists:campus_locations,id'],
            'campus_location_id' => ['nullable', 'exists:campus_locations,id'],
            'category_filter' => ['nullable', 'string', 'max:100'],
            'pic_user_id' => ['required', 'exists:users,id'],
            'notify_unit_head' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function resolveNextRunAt(array $validated, ?MaintenanceSchedule $existing = null): Carbon
    {
        [$hour, $minute] = array_pad(array_map('intval', explode(':', (string) $validated['scheduled_time'])), 2, 0);

        if (! empty($validated['next_run_at'])) {
            return Carbon::parse((string) $validated['next_run_at'])->setTime($hour, $minute, 0);
        }

        if ($existing && $existing->next_run_at !== null) {
            return $existing->next_run_at->copy()->setTime($hour, $minute, 0);
        }

        $cycle = MaintenanceCycle::from((string) $validated['frequency']);

        return $cycle->firstRunAt(
            now(),
            isset($validated['day_of_week']) ? (int) $validated['day_of_week'] : null,
            isset($validated['day_of_month']) ? (int) $validated['day_of_month'] : null,
            (string) $validated['scheduled_time'],
        );
    }
}
