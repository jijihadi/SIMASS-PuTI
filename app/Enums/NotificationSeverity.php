<?php

namespace App\Enums;

enum NotificationSeverity: string
{
    case Info = 'info';
    case Warning = 'warning';
    case Urgent = 'urgent';

    public function label(): string
    {
        return match ($this) {
            self::Info => 'Info',
            self::Warning => 'Peringatan',
            self::Urgent => 'Mendesak',
        };
    }

    public function toastType(): string
    {
        return match ($this) {
            self::Info => 'info',
            self::Warning => 'warning',
            self::Urgent => 'error',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Info => 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-950/40 dark:text-sky-300 dark:border-sky-900',
            self::Warning => 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-900',
            self::Urgent => 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-900',
        };
    }
}
