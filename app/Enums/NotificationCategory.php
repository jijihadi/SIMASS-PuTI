<?php

namespace App\Enums;

enum NotificationCategory: string
{
    case Ticket = 'ticket';
    case Maintenance = 'maintenance';
    case Inventory = 'inventory';
    case Procurement = 'procurement';
    case System = 'system';

    public function label(): string
    {
        return match ($this) {
            self::Ticket => 'Tiket',
            self::Maintenance => 'Maintenance',
            self::Inventory => 'Inventaris',
            self::Procurement => 'Pengadaan',
            self::System => 'Sistem',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Ticket => 'lucide:ticket',
            self::Maintenance => 'lucide:wrench',
            self::Inventory => 'lucide:package',
            self::Procurement => 'lucide:shopping-cart',
            self::System => 'lucide:bell',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Ticket => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-900',
            self::Maintenance => 'bg-purple-50 text-purple-700 border-purple-200 dark:bg-purple-950/40 dark:text-purple-300 dark:border-purple-900',
            self::Inventory => 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-900',
            self::Procurement => 'bg-indigo-50 text-indigo-700 border-indigo-200 dark:bg-indigo-950/40 dark:text-indigo-300 dark:border-indigo-900',
            self::System => 'bg-gray-100 text-gray-700 border-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700',
        };
    }
}
