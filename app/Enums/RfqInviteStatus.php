<?php

namespace App\Enums;

enum RfqInviteStatus: string
{
    case Pending = 'pending';
    case Viewed = 'viewed';
    case Submitted = 'submitted';
    case RevisionRequested = 'revision_requested';
    case Awarded = 'awarded';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Menunggu Vendor',
            self::Viewed => 'Sudah Dibuka Vendor',
            self::Submitted => 'Penawaran Masuk',
            self::RevisionRequested => 'Diminta Revisi',
            self::Awarded => 'Pemenang Terpilih',
            self::Closed => 'Ditutup / Selesai',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'bg-gray-100 text-gray-700 border-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700',
            self::Viewed => 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-900',
            self::Submitted => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-900',
            self::RevisionRequested => 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-900',
            self::Awarded => 'bg-indigo-50 text-indigo-700 border-indigo-200 dark:bg-indigo-950/40 dark:text-indigo-300 dark:border-indigo-900',
            self::Closed => 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-900',
        };
    }

    public function isEditableByVendor(): bool
    {
        return in_array($this, [self::Pending, self::Viewed, self::RevisionRequested], true);
    }
}
