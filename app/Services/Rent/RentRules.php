<?php

namespace App\Services\Rent;

use App\Models\Lease;
use App\Models\RentChange;
use App\Models\Setting;
use App\Services\Payments\ReceiptData;
use Carbon\CarbonImmutable;

/**
 * Legal values used by the rent features. The cap changes every fiscal year, so it is
 * read from settings rather than hard-coded.
 */
class RentRules
{
    /** Addis Ababa rent-increase ceiling for 2026/27, used if the setting is missing. */
    public const DEFAULT_CAP_PERCENT = 11.5;

    /** Addis directive 7/2024: leases run at least two years. */
    public const MIN_LEASE_YEARS = 2;

    /** Days of written notice before a rent increase starts, used if the setting is missing. */
    public const DEFAULT_NOTICE_DAYS = 30;

    public function capPercent(): float
    {
        return (float) Setting::get(Setting::RENT_CAP_PERCENT, self::DEFAULT_CAP_PERCENT);
    }

    public function noticeDays(): int
    {
        return (int) Setting::get(Setting::RENT_NOTICE_DAYS, self::DEFAULT_NOTICE_DAYS);
    }

    /** Largest deposit in months of rent; null while no limit is set. */
    public function maxDepositMonths(): ?float
    {
        $months = (float) Setting::get(Setting::MAX_DEPOSIT_MONTHS, 0);

        return $months > 0 ? $months : null;
    }

    /** Why this deposit is refused, or null when it is fine. */
    public function depositError(int $deposit, int $monthlyRent): ?string
    {
        $months = $this->maxDepositMonths();
        if ($months === null || $deposit <= ($max = (int) floor($monthlyRent * $months))) {
            return null;
        }

        return __('leases.deposit_above_limit', [
            'months' => rtrim(rtrim(number_format($months, 1), '0'), '.'),
            'max' => ReceiptData::birr($max, app()->getLocale()),
        ]);
    }

    /** First day rent can't be paid in cash; null while cash is allowed. */
    public function noCashFrom(): ?CarbonImmutable
    {
        $date = Setting::get(Setting::NO_CASH_FROM);

        return filled($date) ? CarbonImmutable::parse($date) : null;
    }

    /** Cash paid before the rule started can still be recorded. */
    public function cashAllowedOn(CarbonImmutable $date): bool
    {
        $from = $this->noCashFrom();

        return $from === null || $date->lessThan($from);
    }

    /** First day an increase saved today may start without the tenant's written agreement. */
    public function earliestIncreaseDate(): CarbonImmutable
    {
        return CarbonImmutable::today()->addDays($this->noticeDays());
    }

    /**
     * First day from $date on which the rent of this lease may go up, keeping every increase at
     * least twelve months from the others, planned ones included. Decreases don't count.
     */
    public function nextIncreaseDate(Lease $lease, CarbonImmutable $date): CarbonImmutable
    {
        $increases = $lease->rentChanges()
            ->whereColumn('new_rent', '>', 'old_rent')
            ->orderBy('effective_date')
            ->get()
            ->map(fn (RentChange $c) => CarbonImmutable::parse($c->effective_date));

        foreach ($increases as $other) {
            $free = $other->addYearNoOverflow();
            if ($date->lessThan($free) && $other->lessThan($date->addYearNoOverflow())) {
                $date = $free;
            }
        }

        return $date;
    }

    /** Percentage change from $old to $new, e.g. 10000 → 11150 is 11.5. */
    public static function increasePercent(int $old, int $new): float
    {
        return $old > 0 ? round(($new - $old) / $old * 100, 2) : 0.0;
    }

    public function exceedsCap(int $old, int $new): bool
    {
        return self::increasePercent($old, $new) > $this->capPercent();
    }

    /** Highest rent allowed after one increase from $old, in santim. */
    public function maxAllowedRent(int $old): int
    {
        return (int) floor($old * (1 + $this->capPercent() / 100));
    }
}
