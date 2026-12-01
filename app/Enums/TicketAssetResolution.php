<?php

namespace App\Enums;

enum TicketAssetResolution: string
{
    case Repaired = 'repaired';
    case Replaced = 'replaced';
    case NeedsProcurement = 'needs_procurement';
    case Damaged = 'damaged';

    public function label(): string
    {
        return match ($this) {
            self::Repaired => 'Diperbaiki (Normal Kembali)',
            self::Replaced => 'Diganti Aset Lain',
            self::NeedsProcurement => 'Rusak — Perlu Pengadaan / Beli Baru',
            self::Damaged => 'Rusak / Belum Diperbaiki',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Repaired => 'Diperbaiki',
            self::Replaced => 'Diganti Aset Lain',
            self::NeedsProcurement => 'Perlu Pengadaan / Beli Baru',
            self::Damaged => 'Rusak / Belum Diperbaiki',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Repaired => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-400 dark:border-emerald-900',
            self::Replaced => 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/40 dark:text-blue-400 dark:border-blue-900',
            self::NeedsProcurement => 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-400 dark:border-rose-900',
            self::Damaged => 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-400 dark:border-rose-900',
        };
    }
}
