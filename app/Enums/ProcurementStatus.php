<?php

namespace App\Enums;

enum ProcurementStatus: string
{
    case Draft = 'draft';
    case SpecReview = 'spec_review';
    case Approved = 'approved';
    case RfqOpen = 'rfq_open';
    case Executing = 'executing';
    case Handover = 'handover';
    case Completed = 'completed';
    case Canceled = 'canceled';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft Pengadaan',
            self::SpecReview => 'Review Spesifikasi & RAB',
            self::Approved => 'Disetujui Unit Head',
            self::RfqOpen => 'RFQ Vendor Dibuka',
            self::Executing => 'Proses Pengadaan',
            self::Handover => 'Serah Terima / BAST',
            self::Completed => 'Selesai',
            self::Canceled => 'Dibatalkan',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Draft => 'bg-gray-100 text-gray-700 border-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700',
            self::SpecReview => 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-900',
            self::Approved => 'bg-indigo-50 text-indigo-700 border-indigo-200 dark:bg-indigo-950/40 dark:text-indigo-300 dark:border-indigo-900',
            self::RfqOpen => 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-900',
            self::Executing => 'bg-purple-50 text-purple-700 border-purple-200 dark:bg-purple-950/40 dark:text-purple-300 dark:border-purple-900',
            self::Handover => 'bg-teal-50 text-teal-700 border-teal-200 dark:bg-teal-950/40 dark:text-teal-300 dark:border-teal-900',
            self::Completed => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-900',
            self::Canceled => 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-900',
        };
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Completed, self::Canceled], true);
    }

    /**
     * Active lifecycle statuses that lock a replaced source inventory item from duplicate procurements.
     *
     * @return list<string>
     */
    public static function activeValues(): array
    {
        return [
            self::Draft->value,
            self::SpecReview->value,
            self::Approved->value,
            self::RfqOpen->value,
            self::Executing->value,
            self::Handover->value,
        ];
    }
}
