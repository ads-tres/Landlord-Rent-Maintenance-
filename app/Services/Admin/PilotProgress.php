<?php

namespace App\Services\Admin;

use App\Models\Charge;
use App\Models\LandlordFee;
use App\Models\Payment;
use App\Models\SmsMessage;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The pilot plan's numbers: who to call this week, each landlord month by month, who has paid
 * for the app, and the targets at the end. Everything is worked out from saved records, so
 * earlier months stay available.
 *
 * Admin code reads across landlords, so every query skips the landlord scope on purpose.
 */
class PilotProgress
{
    public const FREE_DAYS = 56;

    /** Tell the admin this many days before the free weeks or the paid time ends. */
    private const WARN_DAYS = 7;

    /** This long after the end without paying, the landlord counts as having left. */
    private const LEFT_AFTER_DAYS = 30;

    /** Pilot landlords needed for each target. */
    public const TARGETS = ['active' => 5, 'recorded' => 5, 'paid' => 3];

    /**
     * Where a landlord is: not started, in the free weeks, paid up, asked to pay, or left.
     *
     * @return array{state: string, started: ?CarbonImmutable, free_until: ?CarbonImmutable, until: ?CarbonImmutable, paid: bool}
     */
    public function status(User $landlord): array
    {
        $first = $landlord->pilot_started_on ?? DB::table('landlord_activity_days')->where('landlord_id', $landlord->id)->min('day');
        $started = $first ? CarbonImmutable::parse($first)->startOfDay() : null;
        $freeUntil = $started?->addDays(self::FREE_DAYS);

        // Paid months are added to the end of the free weeks, or of the months already paid for.
        $until = $freeUntil;
        $fees = LandlordFee::query()->where('landlord_id', $landlord->id)->orderBy('paid_on')->orderBy('id')->get();
        foreach ($fees as $fee) {
            $from = $until && $until->gt($fee->paid_on) ? $until : $fee->paid_on;
            $until = $from->addMonthsNoOverflow($fee->months);
        }

        $today = CarbonImmutable::today();
        $state = match (true) {
            $until === null => 'not_started',
            $today->lt($until) => $fees->isEmpty() ? 'free' : 'paid',
            $today->lt($until->addDays(self::LEFT_AFTER_DAYS)) => 'unpaid',
            default => 'left',
        };

        return ['state' => $state, 'started' => $started, 'free_until' => $freeUntil, 'until' => $until, 'paid' => $fees->isNotEmpty()];
    }

    /**
     * Pilot landlords to call, with the reasons.
     *
     * @return Collection<int, array{user: User, reasons: list<string>}>
     */
    public function toCall(): Collection
    {
        return $this->pilots()
            ->map(fn (User $u) => ['user' => $u, 'reasons' => $this->reasons($u)])
            ->filter(fn ($row) => $row['reasons'] !== [])
            ->values();
    }

    /** @return list<string> */
    private function reasons(User $landlord): array
    {
        $status = $this->status($landlord);
        if ($status['state'] === 'left') {
            return [];
        }

        $today = CarbonImmutable::today();
        $reasons = [];

        $last = DB::table('landlord_activity_days')->where('landlord_id', $landlord->id)->max('day');
        if ($last === null) {
            $reasons[] = __('admin.pilot.never_opened');
        } elseif (($days = (int) CarbonImmutable::parse($last)->startOfDay()->diffInDays($today)) >= 7) {
            $reasons[] = __('admin.pilot.inactive', ['days' => $days]);
        }

        // Rent due at least a week ago, within the last month.
        $rent = $this->rentRecorded($landlord->id, $today->subDays(37), $today->subDays(7));
        if ($rent['due'] > 0 && $rent['due'] > $rent['recorded'] * 2) {
            $reasons[] = __('admin.pilot.few_recorded', $rent);
        }

        $failed = SmsMessage::query()->where('landlord_id', $landlord->id)->where('status', 'failed')->where('created_at', '>=', $today->subDays(6))->count();
        if ($failed) {
            $reasons[] = __('admin.pilot.sms_failed', ['count' => $failed]);
        }

        if ($status['until']) {
            $date = ['date' => $status['until']->toDateString()];
            if ($status['state'] === 'unpaid') {
                $reasons[] = __($status['paid'] ? 'admin.pilot.paid_ended' : 'admin.pilot.free_ended', $date);
            } elseif ($today->gte($status['until']->subDays(self::WARN_DAYS))) {
                $reasons[] = __($status['paid'] ? 'admin.pilot.paid_ending' : 'admin.pilot.free_ending', $date);
            }
        }

        return $reasons;
    }

    /**
     * One row per month since the landlord joined, newest first.
     *
     * @return list<array{month: string, active_days: int, due: int, recorded: int, payments: int, sms: int, sms_failed: int}>
     */
    public function months(User $landlord, int $max = 12): array
    {
        $first = CarbonImmutable::parse($landlord->created_at)->startOfMonth();
        $start = $this->status($landlord)['started']?->startOfMonth();
        if ($start?->lt($first)) {
            $first = $start;
        }

        $rows = [];
        for ($month = CarbonImmutable::today()->startOfMonth(); $month->gte($first) && count($rows) < $max; $month = $month->subMonth()) {
            $days = [$month->toDateString(), $month->endOfMonth()->toDateString()];
            $sms = SmsMessage::query()->where('landlord_id', $landlord->id)->where('channel', SmsMessage::CHANNEL_SMS)
                ->where('created_at', '>=', $month)->where('created_at', '<', $month->addMonth());

            $rows[] = [
                'month' => $month->format('Y-m'),
                'active_days' => DB::table('landlord_activity_days')->where('landlord_id', $landlord->id)->whereBetween('day', $days)->count(),
                ...$this->rentRecorded($landlord->id, $month, min($month->endOfMonth(), CarbonImmutable::today())),
                'payments' => Payment::query()->withoutGlobalScopes()->where('landlord_id', $landlord->id)->whereDate('paid_at', '>=', $days[0])->whereDate('paid_at', '<=', $days[1])->count(),
                'sms' => (int) (clone $sms)->sum('segments'),
                'sms_failed' => (clone $sms)->where('status', 'failed')->count(),
            ];
        }

        return $rows;
    }

    /**
     * How many pilot landlords meet each target of the pilot plan.
     *
     * @return array{pilots: int, active: int, recorded: int, paid: int}
     */
    public function targets(): array
    {
        $today = CarbonImmutable::today();
        $pilots = $this->pilots();
        $met = ['pilots' => $pilots->count(), 'active' => 0, 'recorded' => 0, 'paid' => 0];

        foreach ($pilots as $landlord) {
            $status = $this->status($landlord);
            $met['paid'] += (int) $status['paid'];
            if (! $status['started']) {
                continue;
            }

            // Opened the app in each of the last four weeks of the free time (so far, if it's still running).
            $end = min($today, $status['free_until']->subDay());
            if ($status['started']->diffInDays($end) >= 27) {
                $met['active'] += (int) $this->activeEveryWeek($landlord->id, $end);
            }

            // Every rent due in the second four weeks has a payment. Counted once those weeks are over.
            if ($today->gte($status['free_until'])) {
                $rent = $this->rentRecorded($landlord->id, $status['started']->addDays(28), $status['free_until']->subDay());
                $met['recorded'] += (int) ($rent['due'] > 0 && $rent['recorded'] === $rent['due']);
            }
        }

        return $met;
    }

    private function activeEveryWeek(int $landlordId, CarbonImmutable $end): bool
    {
        for ($week = 0; $week < 4; $week++) {
            $last = $end->subWeeks($week);
            $opened = DB::table('landlord_activity_days')->where('landlord_id', $landlordId)
                ->whereBetween('day', [$last->subDays(6)->toDateString(), $last->toDateString()])->exists();
            if (! $opened) {
                return false;
            }
        }

        return true;
    }

    /**
     * Rents due in the period, and how many of them have any payment recorded.
     *
     * @return array{due: int, recorded: int}
     */
    private function rentRecorded(int $landlordId, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $rents = Charge::query()->withoutGlobalScopes()->where('landlord_id', $landlordId)->where('type', 'rent')
            ->whereDate('due_date', '>=', $from->toDateString())->whereDate('due_date', '<=', $to->toDateString());

        return [
            'due' => (clone $rents)->count(),
            'recorded' => $rents->whereHas('allocations', fn ($q) => $q->withoutGlobalScopes())->count(),
        ];
    }

    /** @return Collection<int, User> */
    private function pilots(): Collection
    {
        return User::query()->where('role', User::ROLE_LANDLORD)->where('is_pilot', true)->orderBy('created_at')->get();
    }
}
