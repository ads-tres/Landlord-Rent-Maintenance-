<?php

namespace Tests\Feature;

use App\Models\Charge;
use App\Models\Lease;
use App\Models\Property;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Services\Rent\RentSchedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Adding a lease that began before the landlord used the app. */
class PaidThroughTest extends TestCase
{
    use RefreshDatabase;

    private User $landlord;

    private array $lease;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-24 10:00');
        $this->landlord = User::factory()->create();
        $property = Property::factory()->for($this->landlord, 'landlord')->create();
        $unit = Unit::factory()->for($property)->create(['landlord_id' => $this->landlord->id]);
        $tenant = Tenant::factory()->create(['landlord_id' => $this->landlord->id]);
        $this->lease = [
            'unit_id' => $unit->id, 'tenant_id' => $tenant->id, 'start_date' => '2025-11-10', 'end_date' => '2027-11-09',
            'monthly_rent' => 800_000, 'due_day' => 10, 'condition_notes' => 'Good',
        ];
        $this->actingAsLandlord($this->landlord);
    }

    private function periods(): array
    {
        return Charge::query()->withoutGlobalScopes()->orderBy('period')->pluck('period')->all();
    }

    public function test_a_tenant_who_is_up_to_date_owes_nothing(): void
    {
        $id = $this->postJson('/api/v1/leases', [...$this->lease, 'paid_through' => '2026-12'])
            ->assertCreated()
            ->assertJsonPath('data.first_charge_period', '2027-01')
            ->assertJsonPath('data.balance.outstanding', 0)
            ->json('data.id');

        $this->getJson('/api/v1/dashboard')
            ->assertJsonPath('data.outstanding', 0)
            ->assertJsonPath('data.late_tenants', 0)
            ->assertJsonPath('data.collected_this_month', 0);

        // The next month is charged as usual, and paid first.
        app(RentSchedule::class)->sync(Lease::query()->withoutGlobalScopes()->find($id), now()->addMonth());
        $this->assertSame(['2027-01'], $this->periods());
        $this->postJson('/api/v1/payments', ['lease_id' => $id, 'amount' => 1_600_000, 'paid_at' => '2026-12-24', 'method' => 'cash'])->assertCreated();
        $this->assertSame(['2027-01', '2027-02'], $this->periods());
    }

    public function test_only_the_unpaid_months_are_owed(): void
    {
        $this->postJson('/api/v1/leases', [...$this->lease, 'paid_through' => '2026-10'])
            ->assertCreated()->assertJsonPath('data.balance.outstanding', 1_600_000);

        $this->assertSame(['2026-11', '2026-12'], $this->periods());
    }

    public function test_without_it_every_month_since_the_start_is_owed(): void
    {
        $this->postJson('/api/v1/leases', $this->lease)
            ->assertCreated()->assertJsonPath('data.first_charge_period', null);

        $this->assertCount(14, $this->periods());
    }

    public function test_a_month_before_the_lease_changes_nothing_and_a_future_month_is_refused(): void
    {
        $this->postJson('/api/v1/leases', [...$this->lease, 'paid_through' => '2027-01'])
            ->assertUnprocessable()->assertJsonValidationErrors('paid_through');

        $this->postJson('/api/v1/leases', [...$this->lease, 'paid_through' => '2025-10'])
            ->assertCreated()->assertJsonPath('data.first_charge_period', null);
    }
}
