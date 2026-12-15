<?php

namespace App\Enums;

enum ProcurementType: string
{
    case NewProcurement = 'new_procurement';
    case ReplacementFullChange = 'replacement_full_change';

    public function label(): string
    {
        return match ($this) {
            self::NewProcurement => 'Pengadaan Unit Baru',
            self::ReplacementFullChange => 'Penggantian / Full Change Aset',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::NewProcurement => 'Unit Baru',
            self::ReplacementFullChange => 'Penggantian Penuh',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::NewProcurement => 'bg-indigo-50 text-indigo-700 border-indigo-200 dark:bg-indigo-950/40 dark:text-indigo-300 dark:border-indigo-900',
            self::ReplacementFullChange => 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-900',
        };
    }
}
