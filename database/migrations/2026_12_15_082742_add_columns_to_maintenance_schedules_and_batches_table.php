<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('maintenance_schedules')) {
            Schema::table('maintenance_schedules', function (Blueprint $table): void {
                if (! Schema::hasColumn('maintenance_schedules', 'schedule_code')) {
                    $table->string('schedule_code', 40)->nullable()->unique()->after('id');
                }
                if (! Schema::hasColumn('maintenance_schedules', 'title')) {
                    $table->string('title', 255)->default('')->after('schedule_code');
                }
                if (! Schema::hasColumn('maintenance_schedules', 'maintenance_type')) {
                    $table->string('maintenance_type', 30)->default('preventive')->after('title');
                }
                if (! Schema::hasColumn('maintenance_schedules', 'frequency')) {
                    $table->string('frequency', 30)->default('weekly')->after('maintenance_type');
                }
                if (! Schema::hasColumn('maintenance_schedules', 'day_of_week')) {
                    $table->unsignedTinyInteger('day_of_week')->nullable()->after('frequency');
                }
                if (! Schema::hasColumn('maintenance_schedules', 'day_of_month')) {
                    $table->unsignedTinyInteger('day_of_month')->nullable()->after('day_of_week');
                }
                if (! Schema::hasColumn('maintenance_schedules', 'scheduled_time')) {
                    $table->string('scheduled_time', 8)->default('09:00:00')->after('day_of_month');
                }
                if (! Schema::hasColumn('maintenance_schedules', 'next_run_at')) {
                    $table->timestamp('next_run_at')->nullable()->after('scheduled_time');
                }
                if (! Schema::hasColumn('maintenance_schedules', 'remind_days_before')) {
                    $table->unsignedTinyInteger('remind_days_before')->default(2)->after('next_run_at');
                }
                if (! Schema::hasColumn('maintenance_schedules', 'overdue_repeat_days')) {
                    $table->unsignedTinyInteger('overdue_repeat_days')->default(2)->after('remind_days_before');
                }
                if (! Schema::hasColumn('maintenance_schedules', 'building_id')) {
                    $table->foreignId('building_id')
                        ->nullable()
                        ->after('overdue_repeat_days')
                        ->constrained('campus_locations')
                        ->nullOnDelete();
                }
                if (! Schema::hasColumn('maintenance_schedules', 'campus_location_id')) {
                    $table->foreignId('campus_location_id')
                        ->nullable()
                        ->after('building_id')
                        ->constrained('campus_locations')
                        ->nullOnDelete();
                }
                if (! Schema::hasColumn('maintenance_schedules', 'category_filter')) {
                    $table->string('category_filter', 100)->nullable()->after('campus_location_id');
                }
                if (! Schema::hasColumn('maintenance_schedules', 'pic_user_id')) {
                    $table->foreignId('pic_user_id')
                        ->nullable()
                        ->after('category_filter')
                        ->constrained('users')
                        ->nullOnDelete();
                }
                if (! Schema::hasColumn('maintenance_schedules', 'notify_unit_head')) {
                    $table->boolean('notify_unit_head')->default(true)->after('pic_user_id');
                }
                if (! Schema::hasColumn('maintenance_schedules', 'is_active')) {
                    $table->boolean('is_active')->default(true)->after('notify_unit_head');
                }
                if (! Schema::hasColumn('maintenance_schedules', 'last_completed_at')) {
                    $table->timestamp('last_completed_at')->nullable()->after('is_active');
                }
                if (! Schema::hasColumn('maintenance_schedules', 'last_reminded_at')) {
                    $table->timestamp('last_reminded_at')->nullable()->after('last_completed_at');
                }
                if (! Schema::hasColumn('maintenance_schedules', 'last_overdue_notified_at')) {
                    $table->timestamp('last_overdue_notified_at')->nullable()->after('last_reminded_at');
                }
                if (! Schema::hasColumn('maintenance_schedules', 'last_batch_id')) {
                    $table->foreignId('last_batch_id')
                        ->nullable()
                        ->after('last_overdue_notified_at')
                        ->constrained('bulk_maintenance_batches')
                        ->nullOnDelete();
                }
                if (! Schema::hasColumn('maintenance_schedules', 'created_by')) {
                    $table->foreignId('created_by')
                        ->nullable()
                        ->after('last_batch_id')
                        ->constrained('users')
                        ->nullOnDelete();
                }
                if (! Schema::hasColumn('maintenance_schedules', 'notes')) {
                    $table->text('notes')->nullable()->after('created_by');
                }
                if (! Schema::hasColumn('maintenance_schedules', 'deleted_at')) {
                    $table->softDeletes();
                }

                $table->index(['is_active', 'next_run_at'], 'maintenance_schedules_active_next_idx');
                $table->index('pic_user_id', 'maintenance_schedules_pic_idx');
            });
        }

        if (Schema::hasTable('bulk_maintenance_batches') && ! Schema::hasColumn('bulk_maintenance_batches', 'maintenance_schedule_id')) {
            Schema::table('bulk_maintenance_batches', function (Blueprint $table): void {
                $table->foreignId('maintenance_schedule_id')
                    ->nullable()
                    ->after('performed_by')
                    ->constrained('maintenance_schedules')
                    ->nullOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('bulk_maintenance_batches') && Schema::hasColumn('bulk_maintenance_batches', 'maintenance_schedule_id')) {
            Schema::table('bulk_maintenance_batches', function (Blueprint $table): void {
                $table->dropForeign(['maintenance_schedule_id']);
                $table->dropColumn('maintenance_schedule_id');
            });
        }

        if (Schema::hasTable('maintenance_schedules')) {
            Schema::table('maintenance_schedules', function (Blueprint $table): void {
                foreach (['building_id', 'campus_location_id', 'pic_user_id', 'last_batch_id', 'created_by'] as $fk) {
                    if (Schema::hasColumn('maintenance_schedules', $fk)) {
                        $table->dropForeign([$fk]);
                    }
                }

                $table->dropIndex('maintenance_schedules_active_next_idx');
                $table->dropIndex('maintenance_schedules_pic_idx');

                $columns = array_values(array_filter([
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
                    'deleted_at',
                ], static fn (string $col): bool => Schema::hasColumn('maintenance_schedules', $col)));

                if ($columns !== []) {
                    $table->dropColumn($columns);
                }
            });
        }
    }
};
