<?php

namespace App\Console\Commands;

use App\Models\Application;
use App\Models\Listing;
use App\Models\SmsMessage;
use App\Models\Unit;
use App\Models\User;
use App\Services\Listings\ListingService;
use App\Services\Sms\SmsNotifier;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Daily: closes listings after 30 days, deletes applications that weren't approved once
 * their keep period ends (privacy), and reminds landlords about units empty for 3 and 5
 * months (directive 7/2024: over 6 months unrented is a violation).
 */
#[Signature('listings:daily')]
#[Description('Expire listings, purge old applications and send vacancy reminders')]
class ListingMaintenance extends Command
{
    public function handle(SmsNotifier $notifier, ListingService $listings): int
    {
        $expired = 0;
        Listing::query()->withoutGlobalScopes()
            ->with(['unit' => fn ($q) => $q->withoutGlobalScopes()->with(['property' => fn ($p) => $p->withoutGlobalScopes()])])
            ->whereIn('status', [Listing::STATUS_LIVE, Listing::STATUS_SUSPENDED])
            ->where('expires_at', '<', now())
            ->get()
            ->each(function (Listing $listing) use ($notifier, $listings, &$expired) {
                $wasLive = $listing->status === Listing::STATUS_LIVE;
                $listings->close($listing); // also sets when the applicants' details are deleted
                $expired++;
                $landlord = User::query()->find($listing->landlord_id);
                if ($landlord && $wasLive && $listing->unit?->status === Unit::STATUS_VACANT) {
                    $notifier->toLandlord($landlord, SmsMessage::KIND_LISTING, __('listings.expired_alert', [
                        'unit' => $listing->unit->label,
                        'property' => $listing->unit->property?->name,
                        'app' => config('app.name'),
                    ], $landlord->locale ?: 'am'), $listing);
                }
            });

        $purged = Application::query()->withoutGlobalScopes()
            ->where('status', '!=', 'approved')
            ->whereNotNull('delete_after')
            ->where('delete_after', '<', now())
            ->delete();

        $reminded = 0;
        Unit::query()->withoutGlobalScopes()
            ->with(['property' => fn ($q) => $q->withoutGlobalScopes()])
            ->where('status', Unit::STATUS_VACANT)
            ->whereNotNull('vacant_since')
            ->get()
            ->each(function (Unit $unit) use ($notifier, &$reminded) {
                $months = (int) floor($unit->vacant_since->diffInMonths(now()));
                $milestone = $months >= 5 ? 5 : ($months >= 3 ? 3 : 0);
                if ($milestone === 0 || $unit->vacancy_reminded_months >= $milestone) {
                    return;
                }

                $landlord = User::query()->find($unit->landlord_id);
                if ($landlord) {
                    $locale = $landlord->locale ?: 'am';
                    $notifier->toLandlord($landlord, SmsMessage::KIND_LISTING, __('listings.vacancy_reminder', [
                        'unit' => $unit->label,
                        'property' => $unit->property?->name,
                        'months' => $milestone,
                        'app' => config('app.name'),
                    ], $locale), $unit);
                    $reminded++;
                }
                $unit->forceFill(['vacancy_reminded_months' => $milestone])->saveQuietly();
            });

        $this->info("Expired {$expired} listing(s), deleted {$purged} application(s), {$reminded} vacancy reminder(s).");

        return self::SUCCESS;
    }
}
