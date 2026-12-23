<?php

namespace Tests\Feature;

use App\Models\Lease;
use App\Models\SmsMessage;
use App\Models\User;
use App\Services\Leases\LeaseStatement;
use App\Services\Payments\ReceiptData;
use App\Services\Portal\TenantPortal;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Random\Engine\Mt19937;
use Random\Randomizer;
use Tests\TestCase;

/**
 * Ten weeks of a made-up pilot, day by day, with the real daily jobs. The test keeps its own
 * books for every lease and compares them each evening with what the landlord and the tenant
 * see, so a wrong balance, a lost payment or a wrong reminder shows up here first.
 *
 * REHEARSAL_SEED=7 plays a different ten weeks.
 */
class PilotRehearsalTest extends TestCase
{
    use RefreshDatabase;

    private const DAYS = 70;

    private Randomizer $dice;

    /** @var array<int, array<string, mixed>> lease id => this test's own books */
    private array $books = [];

    /** @var array<int, array<string, mixed>> */
    private array $landlords = [];

    private int $lastMessage = 0;

    private int $references = 0;

    public function test_ten_weeks_of_the_pilot_balance_every_day(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Plays on PostgreSQL, as in production: SQLite compares dates as text.');
        }
        $seed = (int) (getenv('REHEARSAL_SEED') ?: 1);
        $this->dice = new Randomizer(new Mt19937($seed));
        $first = CarbonImmutable::parse('2027-01-04')->addDays($seed * 13 % 90);

        for ($d = 0; $d < self::DAYS; $d++) {
            $day = $first->addDays($d);
            $this->night($day);

            $this->travelTo($day->setTime(8, 0));
            if ($d === 0 || $d === 14) {
                for ($i = 0, $n = $d === 0 ? 2 : 5; $i < $n; $i++) {
                    $this->join($day);
                }
            }
            $this->act($day, 0);

            $this->morningJobs($day);

            $this->travelTo($day->setTime(18, 0));
            $this->act($day, 1);
            $this->special($day, $d);
            $this->compare($day);
        }

        $this->assertGreaterThan(50, array_sum(array_map(fn ($b) => count($b['payments']), $this->books)));
    }

    // --- the days ---------------------------------------------------------------------------

    private function night(CarbonImmutable $day): void
    {
        $this->app['auth']->forgetGuards(); // the jobs run without anyone logged in
        $this->travelTo($day->setTime(0, 15));
        $this->artisan('rent:generate-charges')->assertSuccessful();
        $this->travelTo($day->setTime(0, 30));
        $this->artisan('rent:mark-late')->assertSuccessful();
        foreach ($this->books as &$b) {
            if ($b['active']) {
                $this->addRent($b, $day->addDays(5));
            }
        }
    }

    private function morningJobs(CarbonImmutable $day): void
    {
        $this->app['auth']->forgetGuards();
        $this->lastMessage = (int) SmsMessage::query()->max('id');
        $expected = [];
        foreach ($this->books as $id => $b) {
            foreach ($b['active'] && ! $b['opt_out'] && $this->landlords[$b['landlord']]['reminders'] ? $b['charges'] : [] as $c) {
                $left = $c['amount'] - $c['paid'];
                foreach (['reminder_before' => 3, 'reminder_due' => 0] as $kind => $ahead) {
                    if ($c['type'] === 'rent' && $left > 0 && $c['due'] === $day->addDays($ahead)->toDateString()) {
                        $expected[] = "{$kind} lease {$id}: ".ReceiptData::birr($left, 'en');
                    }
                }
            }
        }

        $this->travelTo($day->setTime(9, 40));
        $this->artisan('rent:change-reminders')->assertSuccessful();
        $this->travelTo($day->setTime(10, 5));
        $this->artisan('rent:send-reminders')->assertSuccessful();
        $this->artisan('rent:send-reminders')->assertSuccessful(); // a second run must not text twice
        $this->travelTo($day->setTime(10, 20));
        $this->artisan('arrears:plans')->assertSuccessful();

        $sent = SmsMessage::query()->where('id', '>', $this->lastMessage)->whereIn('kind', ['reminder_before', 'reminder_due'])->with('related')->get()
            ->map(function (SmsMessage $m) {
                preg_match('/Br [\d,]+(\.\d\d)?/', $m->body, $amount);

                return "{$m->kind} lease {$m->related->lease_id}: ".($amount[0] ?? '?');
            })->sort()->values()->all();
        sort($expected);
        $this->assertSame($expected, $sent, "Reminders on {$day->toDateString()}");
    }

    /** A landlord joins: homes, tenants who moved in months ago or just now, and the rent paid so far. */
    private function join(CarbonImmutable $day): void
    {
        // The third landlord turned reminders off.
        $reminders = count($this->landlords) !== 2;
        $user = User::factory()->create(['is_pilot' => true, 'sms_reminders' => $reminders, 'locale' => 'en', 'name' => 'Landlord', 'calendar_pref' => $this->dice->getInt(0, 1) ? 'ethiopian' : 'gregorian']);
        $this->actingAsLandlord($user);
        $property = $this->postJson('/api/v1/properties', ['name' => 'Compound'])->assertCreated()->json('data.id');
        $units = [];
        for ($i = 1, $n = $this->dice->getInt(2, 6); $i <= $n; $i++) {
            $units[] = $unit = $this->postJson("/api/v1/properties/{$property}/units", ['label' => "Room {$i}"])->assertCreated()->json('data.id');
            $tenant = $this->postJson('/api/v1/tenants', ['full_name' => "Tenant {$i}", 'phone' => sprintf('09%08d', $user->id * 100 + $i), 'privacy_notice_shown' => true])->assertCreated()->json('data.id');
            $optOut = $this->dice->getInt(0, 9) === 0;
            if ($optOut) {
                $this->putJson("/api/v1/tenants/{$tenant}", ['full_name' => "Tenant {$i}", 'reminders_opt_out' => true])->assertOk();
            }
            $start = $day->subDays($this->dice->getInt(0, 3) ? $this->dice->getInt(20, 300) : 0);
            $end = $start->addYears(2)->subDay();
            $rent = $this->dice->getInt(30, 150) * 10_000;
            $dueDay = $this->dice->shuffleArray([1, 5, 15, 28, 30, $start->day > 30 ? 30 : $start->day])[0];
            $id = $this->postJson('/api/v1/leases', [
                'unit_id' => $unit, 'tenant_id' => $tenant, 'start_date' => $start->toDateString(), 'end_date' => $end->toDateString(),
                'monthly_rent' => $rent, 'deposit' => $rent, 'due_day' => $dueDay, 'condition_notes' => 'Good',
            ])->assertCreated()->json('data.id');
            $this->books[$id] = [
                'landlord' => $user->id, 'unit' => $unit, 'start' => $start, 'end' => $end, 'due_day' => $dueDay, 'rents' => ['0000-00' => $rent],
                'charges' => [], 'payments' => [], 'refunds' => [], 'active' => true, 'opt_out' => $optOut,
                'habit' => $this->dice->shuffleArray(['on_time', 'on_time', 'late', 'halves', 'ahead', 'never'])[0],
            ];
            $this->addRent($this->books[$id], $day);

            // What was already paid before Kiray, entered as one payment.
            $old = array_sum(array_map(fn ($c) => $c['due'] < $day->toDateString() ? $c['amount'] : 0, $this->books[$id]['charges']));
            if ($old > 0 && $this->dice->getInt(0, 4)) {
                $this->pay($id, $old, $day);
            }
        }
        $meter = $this->postJson("/api/v1/properties/{$property}/meters", ['name' => 'Water', 'kind' => 'water', 'split_method' => 'equal', 'units' => array_map(fn ($u) => ['unit_id' => $u], $units)])->assertCreated()->json('data.id');

        // Some landlords have a second owner or a caretaker, who record payments too.
        $helpers = [];
        foreach ([User::ROLE_CO_OWNER, User::ROLE_CARETAKER] as $role) {
            if ($this->dice->getInt(0, 1)) {
                $helpers[] = User::factory()->create(['role' => $role, 'landlord_id' => $user->id, 'locale' => 'en']);
            }
        }
        $this->landlords[$user->id] = ['user' => $user, 'meter' => $meter, 'units' => $units, 'reminders' => $reminders, 'team' => [$user, ...$helpers]];
    }

    /** Tenants pay as they usually do; $half is 0 in the morning, 1 in the evening. */
    private function act(CarbonImmutable $day, int $half): void
    {
        foreach (array_keys($this->books) as $id) {
            $b = $this->books[$id];
            if (! $b['active'] || $this->dice->getInt(0, 1) !== $half) {
                continue;
            }
            $open = array_values(array_filter($b['charges'], fn ($c) => $c['paid'] < $c['amount']));
            if ($open === []) {
                continue;
            }
            $days = (int) CarbonImmutable::parse($open[0]['due'])->diffInDays($day, false);
            $left = $open[0]['amount'] - $open[0]['paid'];
            $amount = match ($b['habit']) {
                'on_time' => $days >= -$this->dice->getInt(0, 3) ? $left : 0,
                'late' => $days > $this->dice->getInt(4, 25) ? $left : 0,
                'halves' => $days >= 0 && $this->dice->getInt(0, 6) === 0 ? max(100, intdiv($left, 2)) : 0,
                'ahead' => $days >= 0 ? $left + $this->rentFor($b, '9999-99') * $this->dice->getInt(0, 3) + $this->dice->getInt(0, 1) * 50_000 : 0,
                default => 0,
            };
            if ($amount > 0) {
                $this->pay($id, $amount, $day->subDays($this->dice->getInt(0, 2)));
            }
        }
    }

    /** Things that happen now and then. */
    private function special(CarbonImmutable $day, int $d): void
    {
        foreach ($this->landlords as $l) {
            $mine = array_keys(array_filter($this->books, fn ($b) => $b['landlord'] === $l['user']->id && $b['active']));
            if ($mine === []) {
                continue;
            }
            $id = $mine[$this->dice->getInt(0, count($mine) - 1)];
            $this->actingAsLandlord($l['user']);
            match ($this->dice->getInt(0, 60)) {
                0, 1 => $this->waterBill($l, $day),
                2, 3 => $this->mistake($id, $day),
                4 => $this->increase($id, $day),
                5 => $this->end($id, $day),
                6 => $this->moveOut($id, $day),
                7, 8 => $this->plan($id, $day),
                default => null,
            };
        }
    }

    private function waterBill(array $l, CarbonImmutable $day): void
    {
        $amount = $this->dice->getInt(100, 3000) * 100 + $this->dice->getInt(0, 99);
        $due = $day->addDays($this->dice->getInt(-3, 12));
        $body = ['period' => $day->format('Y-m'), 'amount' => $amount, 'due_date' => $due->toDateString()];
        $bill = $this->postJson("/api/v1/meters/{$l['meter']}/bills", $body)->assertCreated()->json('data.id');
        $this->postJson("/api/v1/meters/{$l['meter']}/bills", $body)->assertJsonValidationErrors('bill'); // a double tap
        $shares = [];
        foreach ($this->books as $id => &$b) {
            if ($b['landlord'] === $l['user']->id && $b['active']) {
                $share = (int) Lease::query()->withoutGlobalScopes()->find($id)->charges()->withoutGlobalScopes()->where('utility_bill_id', $bill)->sole()->amount_due;
                $this->assertEqualsWithDelta($amount / count($l['units']), $share, 1);
                $shares[] = $share;
                $b['charges'][] = ['type' => 'utility', 'period' => $day->format('Y-m'), 'due' => $due->toDateString(), 'amount' => $share, 'paid' => 0];
            }
        }
        $this->assertLessThanOrEqual($amount, array_sum($shares));
    }

    /** A payment typed wrong is removed, and one sent twice from a phone without internet counts once. */
    private function mistake(int $id, CarbonImmutable $day): void
    {
        $before = $this->books[$id];
        $payment = $this->pay($id, $this->dice->getInt(1, 40) * 50_000, $day);
        $this->actingAsLandlord($this->landlords[$before['landlord']]['user']);
        $this->deleteJson("/api/v1/payments/{$payment}")->assertNoContent();
        // Months created only for that payment go away again; the rest is as before.
        $this->books[$id] = $before;

        $this->pay($id, 100_000, $day, twice: true);
    }

    private function increase(int $id, CarbonImmutable $day): void
    {
        $from = $day->addDays($this->dice->getInt(30, 45));
        $old = $this->rentFor($this->books[$id], $from->format('Y-m'));
        $new = intdiv($old * 110, 100);
        $answer = $this->postJson("/api/v1/leases/{$id}/rent-change", ['new_rent' => $new, 'effective_date' => $from->toDateString()]);
        if ($answer->status() === 422) {
            return; // once a year
        }
        $answer->assertOk();
        $this->books[$id]['rents'][$from->format('Y-m')] = $new;
        ksort($this->books[$id]['rents']);
        foreach ($this->books[$id]['charges'] as &$c) {
            // Months already paid ahead keep the old rent.
            if ($c['type'] === 'rent' && $c['period'] >= $from->format('Y-m') && $c['paid'] === 0) {
                $c['amount'] = $new;
            }
        }
    }

    private function plan(int $id, CarbonImmutable $day): void
    {
        $owed = $this->overdue($this->books[$id], $day);
        if ($owed < 1_000) {
            return;
        }
        $half = intdiv($owed, 2);
        $this->postJson("/api/v1/leases/{$id}/payment-plan", ['instalments' => [
            ['due_date' => $day->addDays(5)->toDateString(), 'amount' => $half],
            ['due_date' => $day->addDays(12)->toDateString(), 'amount' => $owed - $half],
        ]])->assertOk()->assertJsonPath('data.plan.total', $owed)->assertJsonPath('data.plan.paid', 0);
    }

    private function end(int $id, CarbonImmutable $day): void
    {
        $this->postJson("/api/v1/leases/{$id}/end", ['ended_on' => $day->toDateString()])->assertOk();
        $b = &$this->books[$id];
        $b['active'] = false;
        $b['charges'] = array_values(array_filter($b['charges'], fn ($c) => $c['period'] <= $day->format('Y-m') || $c['paid'] > 0));
        foreach ($b['charges'] as &$c) {
            if ($c['period'] > $day->format('Y-m')) {
                $c['amount'] = $c['paid']; // nothing more is owed for months after the end
            }
        }
    }

    private function moveOut(int $id, CarbonImmutable $day): void
    {
        $b = &$this->books[$id];
        $deposit = $b['rents']['0000-00'];
        $month = $day->format('Y-m');
        $unpaid = $prepaid = 0;
        foreach ($b['charges'] as $c) {
            $c['period'] <= $month ? $unpaid += $c['amount'] - $c['paid'] : $prepaid += $c['paid'];
        }
        $moveOut = $this->postJson("/api/v1/leases/{$id}/move-out", ['moved_out_on' => $day->toDateString()])->assertSuccessful()->json('data.id');
        $this->postJson("/api/v1/move-outs/{$moveOut}/settle", ['refund_method' => 'cash'])->assertOk();

        $fromDeposit = min($deposit, max(0, $unpaid - $prepaid));
        if ($fromDeposit > 0) {
            $b['payments'][] = ['amount' => $fromDeposit, 'on' => $day->toDateString()];
        }
        if ($prepaid > $unpaid) {
            $b['refunds'][] = ['amount' => $prepaid - $unpaid, 'on' => $day->toDateString()];
        }
        $cover = min($unpaid, $prepaid) + $fromDeposit;
        $b['active'] = false;
        $b['charges'] = array_values(array_filter($b['charges'], fn ($c) => $c['period'] <= $month));
        $this->allocate($b, $cover);
    }

    // --- this test's own books ---------------------------------------------------------------

    private function rentFor(array $b, string $period): int
    {
        $rent = 0;
        foreach ($b['rents'] as $from => $amount) {
            if ($from <= $period) {
                $rent = $amount;
            }
        }

        return $rent;
    }

    /** One rent for each of the 24 months, from the month the lease starts. */
    private function addRent(array &$b, ?CarbonImmutable $until, int $limit = 24): void
    {
        $have = array_column(array_filter($b['charges'], fn ($c) => $c['type'] === 'rent'), 'period');
        for ($m = 0, $added = 0; $m < 24 && $added < $limit; $m++) {
            $month = $b['start']->startOfMonth()->addMonths($m);
            $period = $month->format('Y-m');
            if ($until && $period > $until->format('Y-m')) {
                break;
            }
            if (in_array($period, $have, true)) {
                continue;
            }
            $due = $month->addDays(min($b['due_day'], $month->daysInMonth) - 1)->toDateString();
            $b['charges'][] = ['type' => 'rent', 'period' => $period, 'due' => max($due, $b['start']->toDateString()), 'amount' => $this->rentFor($b, $period), 'paid' => 0];
            $added++;
        }
    }

    /** The oldest unpaid charge first; what is left pays the coming months. */
    private function allocate(array &$b, int $amount): void
    {
        usort($b['charges'], fn ($x, $y) => [$x['due'], $x['period']] <=> [$y['due'], $y['period']]);
        while ($amount > 0) {
            foreach ($b['charges'] as &$c) {
                $part = min($amount, $c['amount'] - $c['paid']);
                $c['paid'] += $part;
                $amount -= $part;
            }
            unset($c);
            if ($amount > 0) {
                $this->addRent($b, null, 1);
            }
        }
    }

    private function pay(int $id, int $amount, CarbonImmutable $on, bool $twice = false): int
    {
        $owner = $this->books[$id]['landlord'];
        $team = $this->landlords[$owner]['team'] ?? [User::query()->findOrFail($owner)];
        $this->actingAsLandlord($team[$this->dice->getInt(0, count($team) - 1)]);
        $body = ['lease_id' => $id, 'amount' => $amount, 'paid_at' => $on->toDateString(), 'method' => 'telebirr', 'reference' => 'TB'.++$this->references, 'client_ref' => 'c'.$this->references];
        $payment = $this->postJson('/api/v1/payments', $body)->assertCreated()->json('data.id');
        if ($twice) {
            $this->postJson('/api/v1/payments', $body)->assertOk()->assertJsonPath('data.id', $payment);
        }
        $this->books[$id]['payments'][] = ['amount' => $amount, 'on' => $on->toDateString()];
        $this->allocate($this->books[$id], $amount);

        return $payment;
    }

    private function overdue(array $b, CarbonImmutable $day, bool $today = false): int
    {
        return array_sum(array_map(fn ($c) => $c['due'] < $day->toDateString() || ($today && $c['due'] === $day->toDateString()) ? $c['amount'] - $c['paid'] : 0, $b['charges']));
    }

    // --- the evening comparison --------------------------------------------------------------

    private function compare(CarbonImmutable $day): void
    {
        $date = $day->toDateString();
        foreach ($this->landlords as $landlordId => $l) {
            $this->actingAsLandlord($l['user']);
            $books = array_filter($this->books, fn ($b) => $b['landlord'] === $landlordId);

            $home = $this->getJson('/api/v1/dashboard')->assertOk()->json('data');
            $month = $day->format('Y-m');
            $sum = fn (string $key) => array_sum(array_map(fn ($b) => array_sum(array_map(fn ($p) => str_starts_with($p['on'], $month) ? $p['amount'] : 0, $b[$key])), $books));
            $this->assertSame($sum('payments') - $sum('refunds'), $home['collected_this_month'], "Collected this month, {$date}");
            $this->assertSame(array_sum(array_map(fn ($b) => $this->overdue($b, $day, true), $books)), $home['outstanding'], "Outstanding, {$date}");
            $this->assertSame(array_sum(array_map(fn ($b) => $this->overdue($b, $day), $books)), $home['late_amount'], "Late, {$date}");

            $behind = collect($this->getJson('/api/v1/arrears')->assertOk()->json('data'))->pluck('owed', 'lease_id')->sortKeys()->all();
            $this->assertSame(array_filter(array_map(fn ($b) => $b['active'] ? $this->overdue($b, $day) : 0, $books)), $behind, "Who is behind, {$date}");

            foreach ($books as $id => $b) {
                $lease = Lease::query()->withoutGlobalScopes()->findOrFail($id);
                $what = "Lease {$id} ({$b['habit']}), {$date}";

                $this->assertSame($this->overdue($b, $day), TenantPortal::for($lease, 'en')['balance_raw'], "{$what}: the tenant's page");

                $upTo = fn (array $rows, string $key, string $value) => array_sum(array_map(fn ($r) => $r[$key] <= $date ? $r[$value] : 0, $rows));
                $balance = $upTo($b['charges'], 'due', 'amount') - $upTo($b['payments'], 'on', 'amount') + $upTo($b['refunds'], 'on', 'amount');
                $this->assertSame($balance, LeaseStatement::build($lease, $b['start']->subYear(), $day, 'en')['closing'], "{$what}: the statement");
            }
        }
    }
}
