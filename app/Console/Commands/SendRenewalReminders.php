<?php

namespace App\Console\Commands;

use App\Models\Lease;
use App\Models\SmsMessage;
use App\Services\Sms\SmsNotifier;
use App\Support\DateDisplay;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Daily: tells landlords on Telegram when a lease ends in 60 and again in 30 days, so there is
 * time to agree a renewal (or plan a move-out), and once more if it ends without either. Without Telegram it shows on the home screen.
 */
#[Signature('leases:renewal-reminders')]
#[Description('Remind landlords about leases ending in 60 and 30 days, or already past their end')]
class SendRenewalReminders extends Command
{
    public const STAGES = [60, 30];

    /** Sent once when the lease has passed its end: no more rent is charged until it is renewed. */
    public const STAGE_ENDED = 0;

    public function handle(SmsNotifier $notifier): int
    {
        $sent = 0;

        Lease::query()->withoutGlobalScopes()
            ->where('status', Lease::STATUS_ACTIVE)
            ->where('end_date', '<=', today()->addDays(max(self::STAGES)))
            ->where(fn ($q) => $q->whereNull('renewal_reminder_days')->orWhere('renewal_reminder_days', '>', self::STAGE_ENDED))
            ->with([
                'landlord',
                'unit' => fn ($q) => $q->withoutGlobalScopes()->with(['property' => fn ($p) => $p->withoutGlobalScopes()]),
                'tenant' => fn ($q) => $q->withoutGlobalScopes(),
            ])
            ->chunkById(200, function ($leases) use ($notifier, &$sent) {
                foreach ($leases as $lease) {
                    $days = (int) today()->diffInDays($lease->end_date, false);
                    // The tightest stage reached that hasn't been sent yet.
                    $stage = $days < 0 ? self::STAGE_ENDED : collect(self::STAGES)->sort()->first(fn ($s) => $days <= $s);
                    if ($stage === null || ($lease->renewal_reminder_days !== null && $lease->renewal_reminder_days <= $stage) || ! $lease->landlord) {
                        continue;
                    }

                    $locale = $lease->landlord->locale ?: 'am';
                    $message = $notifier->toLandlord($lease->landlord, SmsMessage::KIND_RENEWAL_REMINDER, __($days < 0 ? 'renewals.ended' : 'renewals.reminder', [
                        'unit' => $lease->unit->label,
                        'property' => $lease->unit->property->name,
                        'date' => DateDisplay::date($lease->end_date, $locale, $lease->landlord->calendar_pref ?: DateDisplay::GREGORIAN),
                        'days' => $days,
                    ], $locale), $lease);

                    $lease->forceFill(['renewal_reminder_days' => $stage])->save();
                    if ($message) {
                        $sent++;
                    }
                }
            });

        $this->info("Sent {$sent} renewal reminder(s).");

        return self::SUCCESS;
    }
}
