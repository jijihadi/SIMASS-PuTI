<?php

namespace App\Enums;

use Carbon\Carbon;
use Carbon\CarbonInterface;

enum MaintenanceCycle: string
{
    case Weekly = 'weekly';
    case Biweekly = 'biweekly';
    case Monthly = 'monthly';
    case Quarterly = 'quarterly';
    case Semester = 'semester';
    case Yearly = 'yearly';

    public function label(): string
    {
        return match ($this) {
            self::Weekly => 'Mingguan (7 Hari)',
            self::Biweekly => '2 Mingguan (14 Hari)',
            self::Monthly => 'Bulanan',
            self::Quarterly => 'Triwulan (3 Bulan)',
            self::Semester => 'Semester (6 Bulan)',
            self::Yearly => 'Tahunan',
        };
    }

    /**
     * Calculate the next scheduled date strictly after $from while preserving time-of-day.
     */
    public function nextDate(
        CarbonInterface $from,
        ?int $dayOfWeek = null,
        ?int $dayOfMonth = null
    ): Carbon {
        $base = Carbon::instance($from);
        $hour = $base->hour;
        $minute = $base->minute;
        $second = $base->second;

        if ($this === self::Weekly) {
            $next = $base->copy()->addWeek();
            if ($dayOfWeek !== null && $dayOfWeek >= 1 && $dayOfWeek <= 7) {
                $candidate = $base->copy()->startOfWeek(CarbonInterface::MONDAY)
                    ->addDays($dayOfWeek - 1)
                    ->setTime($hour, $minute, $second);
                while ($candidate->lte($base)) {
                    $candidate->addWeek();
                }

                return $candidate;
            }

            return $next;
        }

        if ($this === self::Biweekly) {
            if ($dayOfWeek !== null && $dayOfWeek >= 1 && $dayOfWeek <= 7) {
                $minThreshold = $base->copy()->addDays(8);
                $candidate = $base->copy()->startOfWeek(CarbonInterface::MONDAY)
                    ->addDays($dayOfWeek - 1)
                    ->setTime($hour, $minute, $second);
                while ($candidate->lt($minThreshold)) {
                    $candidate->addWeek();
                }

                return $candidate;
            }

            return $base->copy()->addWeeks(2);
        }

        $months = match ($this) {
            self::Monthly => 1,
            self::Quarterly => 3,
            self::Semester => 6,
            self::Yearly => 12,
        };

        $next = $base->copy()->addMonthsNoOverflow($months);

        if ($dayOfMonth !== null && $dayOfMonth >= 1 && $dayOfMonth <= 28) {
            $targetDay = min($dayOfMonth, $next->daysInMonth);
            $next->setDay($targetDay);
        }

        return $next->setTime($hour, $minute, $second);
    }

    /**
     * Compute the first upcoming run timestamp from $now based on configured day/date and time.
     */
    public function firstRunAt(
        CarbonInterface $now,
        ?int $dayOfWeek = null,
        ?int $dayOfMonth = null,
        string $scheduledTime = '09:00'
    ): Carbon {
        [$hour, $minute] = array_pad(array_map('intval', explode(':', $scheduledTime)), 2, 0);
        $current = Carbon::instance($now);

        if (in_array($this, [self::Weekly, self::Biweekly], true)) {
            $targetDow = ($dayOfWeek !== null && $dayOfWeek >= 1 && $dayOfWeek <= 7) ? $dayOfWeek : (int) $current->isoWeekday();
            $candidate = $current->copy()->startOfWeek(CarbonInterface::MONDAY)
                ->addDays($targetDow - 1)
                ->setTime($hour, $minute, 0);

            if ($candidate->lte($current)) {
                $candidate->addWeek();
            }

            return $candidate;
        }

        $targetDom = ($dayOfMonth !== null && $dayOfMonth >= 1 && $dayOfMonth <= 28)
            ? $dayOfMonth
            : min(28, (int) $current->day);

        $candidate = $current->copy()
            ->setDay(min($targetDom, $current->daysInMonth))
            ->setTime($hour, $minute, 0);

        if ($candidate->lte($current)) {
            $candidate = $candidate->addMonthsNoOverflow(1);
            $candidate->setDay(min($targetDom, $candidate->daysInMonth));
        }

        return $candidate;
    }
}
