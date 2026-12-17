<?php

namespace App\Models;

use App\Enums\InventoryCondition;
use App\Enums\InventoryStatus;
use App\Enums\MaintenanceCycle;
use App\Enums\MaintenanceStatus;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Database\Factories\MaintenanceScheduleFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MaintenanceSchedule extends Model
{
    /** @use HasFactory<MaintenanceScheduleFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'schedule_code',
        'title',
        'maintenance_type',
        'frequency',
        'day_of_week',
        'day_of_month',
        'scheduled_time',
        'next_run_at',
        'remind_days_before',
        'overdue_repeat_days',
        'building_id',
        'campus_location_id',
        'category_filter',
        'pic_user_id',
        'notify_unit_head',
        'is_active',
        'last_completed_at',
        'last_reminded_at',
        'last_overdue_notified_at',
        'last_batch_id',
        'created_by',
        'notes',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'day_of_week' => 'integer',
        'day_of_month' => 'integer',
        'next_run_at' => 'datetime',
        'remind_days_before' => 'integer',
        'overdue_repeat_days' => 'integer',
        'notify_unit_head' => 'boolean',
        'is_active' => 'boolean',
        'last_completed_at' => 'datetime',
        'last_reminded_at' => 'datetime',
        'last_overdue_notified_at' => 'datetime',
    ];

    public function pic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_user_id');
    }

    public function building(): BelongsTo
    {
        return $this->belongsTo(CampusLocation::class, 'building_id');
    }

    public function campusLocation(): BelongsTo
    {
        return $this->belongsTo(CampusLocation::class, 'campus_location_id');
    }

    public function lastBatch(): BelongsTo
    {
        return $this->belongsTo(BulkMaintenanceBatch::class, 'last_batch_id');
    }

    public function batches(): HasMany
    {
        return $this->hasMany(BulkMaintenanceBatch::class, 'maintenance_schedule_id')->orderBy('id', 'desc');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function frequencyEnum(): ?MaintenanceCycle
    {
        return MaintenanceCycle::tryFrom((string) $this->frequency);
    }

    public function getFrequencyLabelAttribute(): string
    {
        return $this->frequencyEnum()?->label() ?? ucfirst((string) $this->frequency);
    }

    public function getScheduleSummaryAttribute(): string
    {
        $time = substr((string) ($this->scheduled_time ?: '09:00'), 0, 5);
        $cycle = $this->frequencyEnum();

        if (in_array($cycle, [MaintenanceCycle::Weekly, MaintenanceCycle::Biweekly], true)) {
            $days = [
                1 => 'Senin',
                2 => 'Selasa',
                3 => 'Rabu',
                4 => 'Kamis',
                5 => 'Jumat',
                6 => 'Sabtu',
                7 => 'Minggu',
            ];
            $dayName = $days[$this->day_of_week] ?? 'Sesuai Tanggal';

            return "Hari {$dayName}, {$time}";
        }

        if ($this->day_of_month !== null) {
            return "Tanggal {$this->day_of_month}, {$time}";
        }

        return $time;
    }

    public function isOverdue(?CarbonInterface $now = null): bool
    {
        if (! $this->is_active || $this->next_run_at === null) {
            return false;
        }

        $current = $now ? Carbon::instance($now) : now();

        return $this->next_run_at->lt($current);
    }

    public function overdueDays(?CarbonInterface $now = null): int
    {
        if (! $this->isOverdue($now) || $this->next_run_at === null) {
            return 0;
        }

        $current = $now ? Carbon::instance($now) : now();

        return max(1, (int) $this->next_run_at->copy()->startOfDay()->diffInDays($current->copy()->startOfDay()));
    }

    public function isDueSoon(?CarbonInterface $now = null): bool
    {
        if (! $this->is_active || $this->next_run_at === null || $this->isOverdue($now)) {
            return false;
        }

        $current = $now ? Carbon::instance($now) : now();
        $leadDays = max(0, (int) $this->remind_days_before);

        return $current->copy()->addDays($leadDays)->gte($this->next_run_at);
    }

    public function activeBatch(): ?BulkMaintenanceBatch
    {
        return $this->batches()
            ->where('status', MaintenanceStatus::InProgress->value)
            ->latest('id')
            ->first();
    }

    /**
     * Build the query for active inventory items matching this schedule's scope.
     *
     * @return Builder<InventoryItem>
     */
    public function matchingItemsQuery(): Builder
    {
        $query = InventoryItem::query()
            ->where('condition', '!=', InventoryCondition::Retired->value)
            ->where('status', '!=', InventoryStatus::Retired->value)
            ->orderBy('asset_code');

        if ($this->building_id !== null) {
            $query->where('building_id', $this->building_id);
        }

        if ($this->campus_location_id !== null) {
            $query->where('campus_location_id', $this->campus_location_id);
        }

        if ($this->category_filter !== null && trim($this->category_filter) !== '') {
            $query->where('category', $this->category_filter);
        }

        return $query;
    }

    public static function generateScheduleCode(): string
    {
        $prefix = 'SCH-MNT-';
        $latest = self::withTrashed()
            ->where('schedule_code', 'like', "{$prefix}%")
            ->orderBy('id', 'desc')
            ->first();

        $number = 1;
        if ($latest && preg_match('/-(\d+)$/', (string) $latest->schedule_code, $matches)) {
            $number = ((int) $matches[1]) + 1;
        }

        for ($attempt = 0; $attempt < 20; $attempt++) {
            $candidate = $prefix.str_pad((string) ($number + $attempt), 4, '0', STR_PAD_LEFT);
            if (! self::withTrashed()->where('schedule_code', $candidate)->exists()) {
                return $candidate;
            }
        }

        return $prefix.strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
    }
}
