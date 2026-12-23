<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Attachment;
use App\Models\Consent;
use App\Models\Lease;
use App\Models\Listing;
use App\Models\Payment;
use App\Models\Property;
use App\Models\SmsMessage;
use App\Models\TelegramLink;
use App\Models\Tenant;
use App\Models\Unit;
use App\Models\User;
use App\Services\Payments\PaymentRecorder;
use App\Services\Rent\RentSchedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TenantPrivacyTest extends TestCase
{
    use RefreshDatabase;

    private User $landlord;

    private Lease $lease;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->travelTo('2026-11-15');
        $this->landlord = User::factory()->create(['locale' => 'en']);
        $property = Property::factory()->for($this->landlord, 'landlord')->create();
        $unit = Unit::factory()->for($property)->create(['landlord_id' => $this->landlord->id, 'status' => 'occupied']);
        $tenant = Tenant::factory()->for($this->landlord, 'landlord')->create(['full_name' => 'Almaz Tesfaye', 'id_number' => 'AA-1']);
        $this->lease = Lease::factory()->create([
            'landlord_id' => $this->landlord->id, 'unit_id' => $unit->id, 'tenant_id' => $tenant->id,
            'start_date' => '2026-10-01', 'end_date' => '2028-09-30',
        ]);
        app(RentSchedule::class)->sync($this->lease);
        app(PaymentRecorder::class)->record($this->lease, ['amount' => 1_000_000, 'paid_at' => '2026-10-02', 'method' => 'cash']);
        $this->post('/fix/'.$this->lease->repair_token, [
            'category' => 'water', 'description' => 'No water', 'photo' => UploadedFile::fake()->image('p.jpg'),
        ]);
    }

    public function test_landlord_can_export_a_tenants_data(): void
    {
        $this->actingAsLandlord($this->landlord);

        $this->get("/api/v1/tenants/{$this->lease->tenant_id}/export", ['Accept' => 'application/json'])
            ->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename="tenant-'.$this->lease->tenant_id.'-data.json"')
            ->assertJsonPath('tenant.full_name', 'Almaz Tesfaye')
            ->assertJsonPath('tenant.id_number', 'AA-1')
            ->assertJsonPath('payments.0.amount_santim', 1_000_000)
            ->assertJsonPath('payments.0.periods', ['2026-10'])
            ->assertJsonPath('repairs.0.description', 'No water')
            ->assertJsonCount(1, 'leases');
    }

    public function test_personal_data_can_be_removed_once_the_lease_has_ended(): void
    {
        $this->actingAsLandlord($this->landlord);
        $tenantId = $this->lease->tenant_id;

        $this->postJson("/api/v1/tenants/{$tenantId}/anonymize")->assertConflict();

        $this->postJson("/api/v1/leases/{$this->lease->id}/end", ['ended_on' => '2026-11-15'])->assertOk();
        $this->postJson("/api/v1/tenants/{$tenantId}/anonymize")
            ->assertOk()
            ->assertJsonPath('data.full_name', "Removed tenant #{$tenantId}")
            ->assertJsonPath('data.has_id_number', false);

        $tenant = Tenant::query()->find($tenantId);
        $this->assertNull($tenant->id_number);
        $this->assertNull($tenant->address);
        $this->assertSame('+251000000000', $tenant->phone);

        // Photos are gone; the payment amount stays for tax records.
        $this->assertSame(0, Attachment::query()->count());
        Storage::disk('local')->assertDirectoryEmpty('attachments/'.$this->landlord->id.'/2026/11');
        $this->assertSame(1_000_000, (int) Payment::query()->sum('amount'));
    }

    public function test_removal_also_clears_messages_telegram_and_applications(): void
    {
        $this->actingAsLandlord($this->landlord);
        $tenant = $this->lease->tenant;
        $link = ['landlord_id' => $this->landlord->id, 'consented_at' => now()];
        TelegramLink::query()->create([...$link, 'linkable_type' => $tenant->getMorphClass(), 'linkable_id' => $tenant->id, 'chat_id' => 77]);
        TelegramLink::query()->create([...$link, 'linkable_type' => $this->landlord->getMorphClass(), 'linkable_id' => $this->landlord->id, 'chat_id' => 5]);
        $sms = fn (string $to, string $status = 'sent', ?int $landlordId = null) => SmsMessage::query()->create([
            'landlord_id' => $landlordId ?? $this->landlord->id, 'to' => $to, 'kind' => 'receipt', 'body' => 'Dear Almaz', 'segments' => 2, 'status' => $status,
        ]);
        $bySms = $sms($tenant->phone);
        $byTelegram = $sms('77');
        $waiting = $sms($tenant->phone, 'queued');
        $someoneElse = $sms('+251922000009');
        $otherLandlord = $sms($tenant->phone, 'sent', User::factory()->create()->id);
        $listing = new Listing(['unit_id' => $this->lease->unit_id, 'asking_rent' => 1_000_000, 'available_from' => '2026-10-01', 'status' => Listing::STATUS_CLOSED]);
        $listing->landlord_id = $this->landlord->id;
        $listing->save();
        foreach ([$tenant->phone, '+251922000009'] as $phone) {
            $application = new Application(['listing_id' => $listing->id, 'full_name' => 'Someone', 'phone' => $phone, 'household_size' => 2, 'move_in_date' => '2026-10-01', 'status' => 'approved']);
            $application->landlord_id = $this->landlord->id;
            $application->save();
        }

        $this->postJson("/api/v1/leases/{$this->lease->id}/end", ['ended_on' => '2026-11-15'])->assertOk();
        $this->postJson("/api/v1/tenants/{$tenant->id}/anonymize")->assertOk();

        foreach ([$bySms, $byTelegram] as $message) {
            $this->assertSame(['', '', 2], array_values($message->refresh()->only(['to', 'body', 'segments'])));
        }
        $this->assertModelMissing($waiting);
        $this->assertSame('Dear Almaz', $someoneElse->refresh()->body);
        $this->assertSame('Dear Almaz', $otherLandlord->refresh()->body);
        $this->assertSame([5], TelegramLink::query()->pluck('chat_id')->all());
        $this->assertSame(['+251922000009'], Application::query()->pluck('phone')->all());
    }

    public function test_tenant_with_payments_cannot_be_hard_deleted(): void
    {
        $this->actingAsLandlord($this->landlord);
        $this->postJson("/api/v1/leases/{$this->lease->id}/end", ['ended_on' => '2026-11-15']);

        $this->deleteJson("/api/v1/tenants/{$this->lease->tenant_id}")
            ->assertConflict()
            ->assertJsonPath('message', fn ($m) => str_contains($m, 'personal details'));
    }

    public function test_another_landlord_cannot_export_or_anonymize(): void
    {
        $this->actingAsLandlord();

        $this->getJson("/api/v1/tenants/{$this->lease->tenant_id}/export")->assertNotFound();
        $this->postJson("/api/v1/tenants/{$this->lease->tenant_id}/anonymize")->assertNotFound();
    }

    public function test_privacy_page(): void
    {
        $this->get('/privacy?lang=am')->assertOk()->assertSee('የግላዊነት ማሳሰቢያ');
        $this->get('/privacy?lang=en')->assertOk()->assertSee('72 hours')
            ->assertSee(config('app.name').' helps landlords')->assertDontSee(':app')->assertDontSee('You can also contact us');
        config(['app.privacy_contact' => '0911000000']);
        $this->get('/privacy?lang=en')->assertSee('You can also contact us: 0911000000');
    }

    public function test_both_languages_say_the_same_things(): void
    {
        $shape = fn (string $l) => array_map(fn ($s) => is_array($s['p']) ? count($s['p']) : 0, __('privacy.sections', [], $l));
        $this->assertSame($shape('en'), $shape('am'));
        foreach (['en', 'am'] as $locale) {
            $this->assertStringContainsString(Consent::PRIVACY_NOTICE_VERSION, __('privacy.updated', [], $locale));
        }
        $this->get('/?lang=en')->assertSee(route('privacy'));
    }
}
