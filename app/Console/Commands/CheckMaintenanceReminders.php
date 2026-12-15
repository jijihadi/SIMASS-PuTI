<?php

namespace App\Console\Commands;

use App\Services\MaintenanceReminderService;
use Illuminate\Console\Command;

class CheckMaintenanceReminders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'inventory:check-maintenance-reminders';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Periksa jadwal maintenance rutin yang jatuh tempo atau terlambat dan kirim notifikasi ke PIC serta Unit Head.';

    public function __construct(
        public MaintenanceReminderService $reminderService
    ) {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $stats = $this->reminderService->processDueSchedules();

        $this->info(sprintf(
            'Checked %d schedules: %d upcoming reminder(s), %d overdue alert(s) dispatched.',
            $stats['schedules_checked'],
            $stats['upcoming_sent'],
            $stats['overdue_sent'],
        ));

        return self::SUCCESS;
    }
}
