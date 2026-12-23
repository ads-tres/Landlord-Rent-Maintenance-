<?php

namespace Tests\Feature;

use App\Http\Middleware\CoOwnerLimits;
use App\Models\DeviceToken;
use App\Models\Lease;
use App\Models\MaintenanceRequest;
use App\Models\Payment;
use App\Models\Property;
use App\Models\TelegramLink;
use App\Models\Unit;
use App\Models\User;
use App\Services\Account\AccountDeletion;
use App\Services\Rent\RentSchedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CoOwnerTest extends TestCase
{
    use RefreshDatabase;

    private User $landlord;

    private Property $property;

    private Lease $lease;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-11-15 10:00');
        $this->landlord = User::factory()->create(['locale' => 'en', 'calendar_pref' => 'gregorian', 'name' => 'Abel', 'phone' => '+251911000001']);
        $this->property = Property::factory()->for($this->landlord, 'landlord')->create(['name' => 'Bole Compound']);
        $unit = Unit::factory()->for($this->property)->create(['landlord_id' => $this->landlord->id, 'label' => 'Room 1', 'status' => 'occupied']);
        $this->lease = Lease::factory()->create([
            'landlord_id' => $this->landlord->id, 'unit_id' => $unit->id,
            'start_date' => '2026-11-01', 'end_date' => '2028-10-31', 'monthly_rent' => 1_000_000, 'due_day' => 1,
        ]);
        app(RentSchedule::class)->sync($this->lease);
    }

    private function add(string $role = 'co_owner', string $phone = '0922000002', string $name = 'Sara'): User
    {
        $this->actingAsLandlord($this->landlord);
        $id = $this->postJson('/api/v1/team', ['phone' => $phone, 'name' => $name, 'role' => $role])
            ->assertCreated()->assertJsonPath('data.role', $role)->json('data.id');

        return User::query()->findOrFail($id);
    }

    public function test_second_owner_logs_in_and_manages_the_same_homes(): void
    {
        $this->add();
        $this->assertStringContainsString('Abel added you as second owner', $this->sms->sent[0]['message']);

        $this->app['auth']->forgetGuards();
        $this->postJson('/api/v1/auth/otp', ['phone' => '+251922000002'])->assertAccepted();
        $token = $this->postJson('/api/v1/auth/verify', ['phone' => '+251922000002', 'code' => $this->sms->lastCodeFor('+251922000002')])
            ->assertOk()->assertJsonPath('is_new', false)->json('token');
        $this->withToken($token)->getJson('/api/v1/auth/me')
            ->assertJsonPath('data.role', 'co_owner')->assertJsonPath('data.landlord_name', 'Abel');

        $sara = User::query()->where('phone', '+251922000002')->sole();
        $this->actingAsLandlord($sara);
        $this->getJson('/api/v1/properties')->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/reports/quarterly')->assertOk();
        $this->getJson('/api/v1/reports/annual?format=xlsx')->assertOk();
        $this->getJson('/api/v1/expenses')->assertOk();
        $this->get('/api/v1/account/export')->assertOk();
        $this->get("/api/v1/leases/{$this->lease->id}/agreement")->assertOk();
        $this->getJson("/api/v1/tenants/{$this->lease->tenant_id}")->assertOk()->assertJsonStructure(['data' => ['id_number']]);

        // What she adds belongs to the shared account, so the main owner sees it.
        $id = $this->postJson('/api/v1/properties', ['name' => 'Yeka House'])->assertCreated()->json('data.id');
        $this->assertSame($this->landlord->id, Property::query()->withoutGlobalScopes()->findOrFail($id)->landlord_id);
        $this->actingAsLandlord($this->landlord);
        $this->getJson('/api/v1/properties')->assertJsonCount(2, 'data');

        // Another landlord's data stays out of reach.
        $other = Property::factory()->for(User::factory(), 'landlord')->create();
        $this->actingAsLandlord($sara);
        $this->getJson("/api/v1/properties/{$other->id}")->assertNotFound();
    }

    public function test_some_things_stay_with_the_main_owner(): void
    {
        $sara = $this->add();
        $this->landlord->forceFill(['deletion_requested_at' => now()])->save();
        $this->actingAsLandlord($sara);

        $this->postJson('/api/v1/account/deletion', ['phone' => '0922000002'])->assertForbidden()->assertJsonPath('message', 'Only the main owner can do this.');
        $this->deleteJson('/api/v1/account/deletion')->assertForbidden();
        $this->getJson('/api/v1/payout-account')->assertForbidden();
        $this->putJson('/api/v1/payout-account', [])->assertForbidden();
        $this->postJson('/api/v1/team', ['phone' => '0933000003', 'name' => 'Third', 'role' => 'co_owner'])->assertForbidden();
        $this->deleteJson("/api/v1/team/{$sara->id}")->assertForbidden();
        $this->assertNull($sara->refresh()->removed_at);

        // She is told that the account is closing.
        $this->getJson('/api/v1/auth/me')->assertJsonPath('data.deletion_scheduled_for', '2026-12-15');

        // She can add and remove caretakers.
        $id = $this->postJson('/api/v1/team', ['phone' => '0933000003', 'name' => 'Bekele'])->assertCreated()->assertJsonPath('data.role', 'caretaker')->json('data.id');
        $this->assertSame($this->landlord->id, User::query()->findOrFail($id)->landlord_id);
        $this->getJson('/api/v1/team')->assertJsonPath('data.0.role', 'co_owner')->assertJsonPath('data.1.name', 'Bekele');
        $this->deleteJson("/api/v1/team/{$id}")->assertNoContent();
    }

    public function test_every_main_owner_entry_matches_a_route(): void
    {
        $actions = collect(Route::getRoutes()->getRoutes())->map->getActionName();
        foreach (CoOwnerLimits::MAIN_OWNER_ONLY as $entry) {
            $this->assertTrue($actions->contains($entry), "No route for {$entry}");
        }
    }

    public function test_settings_are_shared_where_they_should_be(): void
    {
        $sara = $this->add();
        $this->actingAsLandlord($sara);
        $this->patchJson('/api/v1/auth/me', ['sms_reminders' => false, 'name' => 'Sara T.', 'locale' => 'am', 'id_number' => 'X'])
            ->assertOk()->assertJsonPath('data.sms_reminders', false)->assertJsonPath('data.name', 'Sara T.');

        $this->landlord->refresh();
        $this->assertFalse($this->landlord->sms_reminders);
        $this->assertSame(['Abel', 'en', null], [$this->landlord->name, $this->landlord->locale, $this->landlord->id_number]);
        $this->assertNull($sara->refresh()->id_number);

        $this->postJson('/api/v1/onboarding/dismiss')->assertOk()->assertJsonPath('data.dismissed', true);
        $this->assertNotNull($this->landlord->refresh()->onboarding_dismissed_at);
    }

    public function test_both_owners_get_alerts_and_payments_show_who_logged_them(): void
    {
        config(['telegram.token' => 'TEST']);
        Http::fake(['*' => Http::response(['ok' => true, 'result' => ['message_id' => 1]])]);
        $sara = $this->add();
        foreach ([[$this->landlord, 5], [$sara, 6]] as [$user, $chat]) {
            TelegramLink::query()->create(['landlord_id' => $this->landlord->id, 'linkable_type' => $user->getMorphClass(), 'linkable_id' => $user->id, 'chat_id' => $chat, 'consented_at' => now()]);
        }

        $this->post('/fix/'.$this->lease->repair_token, ['category' => 'water', 'description' => 'No water']);
        $this->assertSame(1, MaintenanceRequest::query()->withoutGlobalScopes()->count());
        foreach ([5, 6] as $chat) {
            Http::assertSent(fn ($r) => (int) $r['chat_id'] === $chat);
        }

        $this->actingAsLandlord($sara);
        $this->postJson('/api/v1/payments', [
            'lease_id' => $this->lease->id, 'amount' => 1_000_000, 'paid_at' => '2026-11-15', 'method' => 'cash', 'send_sms' => false,
        ])->assertCreated()->assertJsonPath('data.recorded_by_name', 'Sara');
        $this->assertSame($this->landlord->id, Payment::query()->withoutGlobalScopes()->sole()->landlord_id);
    }

    public function test_removing_the_second_owner_ends_access_and_alerts(): void
    {
        $sara = $this->add();
        $sara->createToken('phone');
        DeviceToken::query()->create(['token' => 'abc', 'user_id' => $sara->id, 'platform' => 'android', 'last_seen_at' => now()]);
        TelegramLink::query()->create(['landlord_id' => $this->landlord->id, 'linkable_type' => $sara->getMorphClass(), 'linkable_id' => $sara->id, 'chat_id' => 6, 'consented_at' => now()]);

        $this->deleteJson("/api/v1/team/{$sara->id}")->assertNoContent();
        $this->assertSame([0, 0, 0], [$sara->tokens()->count(), DeviceToken::query()->count(), TelegramLink::query()->count()]);

        $this->actingAsLandlord($sara->refresh());
        $this->getJson('/api/v1/properties')->assertForbidden();
        $this->app['auth']->forgetGuards();
        $this->postJson('/api/v1/auth/otp', ['phone' => '+251922000002'])->assertAccepted();
        $this->postJson('/api/v1/auth/verify', ['phone' => '+251922000002', 'code' => $this->sms->lastCodeFor('+251922000002')])->assertForbidden();
    }

    public function test_invites_are_checked(): void
    {
        $this->add();
        $this->postJson('/api/v1/team', ['phone' => '0933000003', 'name' => 'Third', 'role' => 'co_owner'])->assertJsonValidationErrors('phone');
        $this->postJson('/api/v1/team', ['phone' => '0933000003', 'name' => 'Third', 'role' => 'admin'])->assertJsonValidationErrors('role');

        // A wrong tap can't change someone's rights.
        $this->postJson('/api/v1/team', ['phone' => '0922000002', 'name' => 'Sara'])->assertJsonValidationErrors('phone');
        $this->assertSame('co_owner', User::query()->where('phone', '+251922000002')->value('role'));

        // Sending the invite again is fine.
        $this->add();

        User::factory()->create(['phone' => '+251944000004']);
        $this->postJson('/api/v1/team', ['phone' => '0944000004', 'name' => 'Landlord'])->assertJsonValidationErrors('phone');
    }

    public function test_closing_the_account_removes_the_second_owner(): void
    {
        $sara = $this->add();
        app(AccountDeletion::class)->purge($this->landlord);
        $this->assertNull(User::query()->find($sara->id));
    }

    public function test_caretaker_never_gets_a_tenants_id_number(): void
    {
        Storage::fake('local');
        $caretaker = $this->add('caretaker', '0933000003', 'Bekele');
        $this->lease->tenant->update(['id_number' => 'AA-1']);
        $this->post("/api/v1/leases/{$this->lease->id}/documents", ['photo' => UploadedFile::fake()->image('p.jpg')])
            ->assertOk()->assertJsonCount(1, 'data.documents');
        $photo = $this->lease->attachments()->sole()->id;
        $this->get("/api/v1/attachments/{$photo}")->assertOk();

        $this->actingAsLandlord($caretaker);
        $tenant = "/api/v1/tenants/{$this->lease->tenant_id}";
        $this->getJson($tenant)->assertOk()->assertJsonMissingPath('data.id_number')->assertJsonPath('data.has_id_number', true);
        $this->getJson("/api/v1/leases/{$this->lease->id}")->assertOk()->assertJsonCount(0, 'data.documents');
        $this->getJson("/api/v1/attachments/{$photo}")->assertForbidden();

        // Changing the phone number leaves the ID number alone, even if one is sent.
        $this->putJson($tenant, ['full_name' => 'Almaz', 'phone' => '0955000005', 'id_number' => 'ZZ-9'])->assertOk();
        $this->assertSame('AA-1', $this->lease->tenant->refresh()->id_number);
    }
}
