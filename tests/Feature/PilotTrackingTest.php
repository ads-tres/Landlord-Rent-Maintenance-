<?php

namespace Tests\Feature;

use App\Models\LandlordFee;
use App\Models\Lease;
use App\Models\Property;
use App\Models\SmsMessage;
use App\Models\Unit;
use App\Models\User;
use App\Services\Account\AccountDeletion;
use App\Services\Admin\PilotProgress;
use App\Services\Rent\RentSchedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PilotTrackingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $landlord;

    private PilotProgress $progress;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-11-02 10:00');
        $this->admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'phone' => '+251900000001']);
        $this->landlord = User::factory()->create(['name' => 'Abebe', 'is_pilot' => true, 'locale' => 'en']);
        $this->progress = app(PilotProgress::class);
    }

    private function openApp(string ...$days): void
    {
        foreach ($days as $day) {
            DB::table('landlord_activity_days')->insert(['landlord_id' => $this->landlord->id, 'day' => $day]);
        }
    }

    /** @return list<Lease> leases with rent due on the 5th of each month */
    private function leases(int $count): array
    {
        $property = Property::factory()->for($this->landlord, 'landlord')->create();

        return array_map(function () use ($property) {
            $unit = Unit::factory()->for($property)->create(['landlord_id' => $this->landlord->id]);
            $lease = Lease::factory()->create(['landlord_id' => $this->landlord->id, 'unit_id' => $unit->id, 'start_date' => '2026-11-05', 'end_date' => '2028-11-04', 'monthly_rent' => 500_000, 'due_day' => 5]);
            app(RentSchedule::class)->sync($lease);

            return $lease;
        }, range(1, $count));
    }

    private function pay(Lease $lease, string $date): void
    {
        $this->actingAsLandlord($this->landlord);
        $this->postJson('/api/v1/payments', ['lease_id' => $lease->id, 'amount' => 500_000, 'paid_at' => $date, 'method' => 'cash', 'send_sms' => false])->assertCreated();
    }

    private function reasons(): array
    {
        return $this->progress->toCall()->first()['reasons'] ?? [];
    }

    public function test_free_weeks_and_paid_months_follow_each_other(): void
    {
        $this->assertSame('not_started', $this->progress->status($this->landlord)['state']);

        $this->openApp('2026-11-02');
        $status = $this->progress->status($this->landlord);
        $this->assertSame(['free', '2026-12-28'], [$status['state'], $status['until']->toDateString()]);

        // Paying early doesn't shorten the free weeks.
        $this->travelTo('2026-12-20 10:00');
        $this->actingAs($this->admin)->post("/admin/landlords/{$this->landlord->id}/fees", ['paid_on' => '2026-12-20', 'amount_birr' => 199, 'months' => 1, 'reference' => 'TB1'])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(199_00, LandlordFee::query()->sole()->amount);
        $status = $this->progress->status($this->landlord);
        $this->assertSame(['paid', '2027-01-28'], [$status['state'], $status['until']->toDateString()]);

        $this->travelTo('2027-01-10 10:00');
        $this->assertSame('paid', $this->progress->status($this->landlord)['state']);
        $this->travelTo('2027-01-28 10:00');
        $this->assertSame('unpaid', $this->progress->status($this->landlord)['state']);
        $this->travelTo('2027-02-27 10:00');
        $this->assertSame('left', $this->progress->status($this->landlord)['state']);
        $this->assertSame([], $this->reasons());

        // Paying again after a gap counts from the day they paid.
        LandlordFee::query()->create(['landlord_id' => $this->landlord->id, 'paid_on' => '2027-02-27', 'amount' => 1_990_00, 'months' => 12]);
        $this->assertSame('2028-02-27', $this->progress->status($this->landlord)['until']->toDateString());
    }

    public function test_landlords_to_call(): void
    {
        $this->assertSame(['Has not opened the app yet'], $this->reasons());

        $leases = $this->leases(3);
        $this->openApp('2026-11-02', '2026-11-11');
        $this->travelTo('2026-11-11 10:00');
        $this->assertSame([], $this->reasons()); // rent was due less than a week ago

        $this->travelTo('2026-11-12 10:00');
        $this->assertSame(['Only 0 of 3 rents recorded, a week after they were due'], $this->reasons());
        $this->pay($leases[0], '2026-11-12');
        $this->pay($leases[1], '2026-11-12');
        $this->assertSame([], $this->reasons());

        SmsMessage::query()->create(['landlord_id' => $this->landlord->id, 'to' => '+251911000009', 'channel' => 'sms', 'kind' => 'receipt', 'body' => 'x', 'segments' => 1, 'status' => 'failed']);
        $this->assertSame(['1 SMS failed in the last 7 days'], $this->reasons());

        $this->travelTo('2026-11-19 10:00');
        $this->assertSame(['Not in the app for 7 days'], $this->reasons());

        $this->openApp('2026-12-21');
        $this->travelTo('2026-12-21 10:00');
        $this->assertContains('Free weeks end on 2026-12-28: talk about the price', $this->reasons());
        $this->travelTo('2026-12-28 10:00');
        $this->assertContains('Free weeks ended on 2026-12-28, not paid yet', $this->reasons());

        // Landlords outside the pilot aren't listed.
        $this->landlord->update(['is_pilot' => false]);
        $this->assertCount(0, $this->progress->toCall());
    }

    public function test_targets(): void
    {
        [$lease] = $this->leases(1);
        $this->openApp('2026-11-02', '2026-12-02', '2026-12-09', '2026-12-16', '2026-12-23');
        $this->travelTo('2026-11-05 10:00');
        $this->pay($lease, '2026-11-05');

        // Rent due on 5 December falls in weeks 5 to 8 and isn't recorded yet.
        $this->travelTo('2026-12-28 10:00');
        $this->artisan('rent:generate-charges');
        $this->assertSame(['pilots' => 1, 'active' => 1, 'recorded' => 0, 'paid' => 0], $this->progress->targets());

        $this->pay($lease, '2026-12-28');
        LandlordFee::query()->create(['landlord_id' => $this->landlord->id, 'paid_on' => '2026-12-28', 'amount' => 199_00, 'months' => 1]);
        $this->assertSame(['pilots' => 1, 'active' => 1, 'recorded' => 1, 'paid' => 1], $this->progress->targets());

        // One week without the app misses the first target.
        DB::table('landlord_activity_days')->where('day', '2026-12-09')->delete();
        $this->assertSame(0, $this->progress->targets()['active']);
    }

    public function test_months_stay_available(): void
    {
        [$lease] = $this->leases(1);
        $this->openApp('2026-11-02', '2026-11-03');
        $this->travelTo('2026-11-05 10:00');
        $this->pay($lease, '2026-11-05');
        SmsMessage::query()->create(['landlord_id' => $this->landlord->id, 'to' => '+251911000009', 'channel' => 'sms', 'kind' => 'receipt', 'body' => 'x', 'segments' => 3, 'status' => 'sent']);

        $this->travelTo('2027-01-31 10:00');
        $this->artisan('rent:generate-charges');
        $months = $this->progress->months($this->landlord);
        $this->assertSame(['2027-01', '2026-12', '2026-11'], array_column($months, 'month'));
        $this->assertSame(['month' => '2026-11', 'active_days' => 3, 'due' => 1, 'recorded' => 1, 'payments' => 1, 'sms' => 3, 'sms_failed' => 0], $months[2]);
        $this->assertSame([1, 0, 0], [$months[1]['due'], $months[1]['recorded'], $months[1]['sms']]);
    }

    public function test_admin_pages_and_forms(): void
    {
        $this->openApp('2026-11-02');
        $url = "/admin/landlords/{$this->landlord->id}";
        $this->actingAs($this->admin);
        $this->get('/admin')->assertOk()->assertSee('Landlords to call')->assertSee('0 of 1 (target 5)')->assertSee('Free until 2026-12-28');
        $this->get($url)->assertOk()->assertSee('Month by month')->assertSee('2026-11')->assertSee('No payments yet.')->assertSee('value="199"', false);

        $this->put("{$url}/pilot", ['pilot_started_on' => '2026-10-20'])->assertSessionHasNoErrors();
        $this->get('/admin')->assertSee('Free until 2026-12-15');
        $this->put("{$url}/pilot", ['pilot_started_on' => ''])->assertSessionHasNoErrors();
        $this->get('/admin')->assertSee('Free until 2026-12-28');

        $this->post("{$url}/fees", ['paid_on' => '2026-11-03', 'amount_birr' => 0, 'months' => 13])->assertSessionHasErrors(['paid_on', 'amount_birr', 'months']);
        $this->post("{$url}/fees", ['paid_on' => '2026-11-02', 'amount_birr' => 399, 'months' => 1])->assertSessionHasNoErrors();
        $this->get('/admin')->assertSee('399');
        $fee = LandlordFee::query()->sole();

        $other = User::factory()->create();
        $this->delete("/admin/landlords/{$other->id}/fees/{$fee->id}")->assertNotFound();
        $this->delete("{$url}/fees/{$fee->id}")->assertRedirect();
        $this->assertSame(0, LandlordFee::query()->count());

        $this->actingAs($this->landlord)->post("{$url}/fees", ['paid_on' => '2026-11-02', 'amount_birr' => 399, 'months' => 1])->assertRedirect('/admin/login');
        $this->assertSame(0, LandlordFee::query()->count());
    }

    public function test_deleting_an_account_keeps_only_the_amount(): void
    {
        LandlordFee::query()->create(['landlord_id' => $this->landlord->id, 'paid_on' => '2026-11-02', 'amount' => 199_00, 'months' => 1, 'reference' => 'Abebe TB1']);
        app(AccountDeletion::class)->purge($this->landlord);
        $fee = LandlordFee::query()->sole();
        $this->assertSame([null, null, 199_00], [$fee->landlord_id, $fee->reference, $fee->amount]);
    }
}
