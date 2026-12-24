<?php

namespace App\Services\Rent;

use App\Models\Charge;
use App\Models\Lease;
use App\Models\Unit;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Ends an active lease: drops unpaid charges after the end month and frees the unit. */
class LeaseEnder
{
    public function end(Lease $lease, CarbonImmutable $endedOn): void
    {
        DB::transaction(function () use ($lease, $endedOn) {
            $lease->update([
                'status' => Lease::STATUS_ENDED,
                'terminated_on' => $endedOn->isSameDay($lease->end_date) ? null : $endedOn,
            ]);

            $lease->charges()
                ->where('period', '>', $endedOn->format('Y-m'))
                ->whereDoesntHave('allocations')
                ->delete();

            // A later month that was only partly paid: the rest is not owed either.
            $lease->charges()
                ->where('period', '>', $endedOn->format('Y-m'))
                ->where('status', '!=', Charge::STATUS_PAID)
                ->get()
                ->each(function (Charge $charge) {
                    $charge->amount_due = $charge->amountPaid();
                    $charge->refreshStatus();
                });

            $lease->unit->update(['status' => Unit::STATUS_VACANT]); // model update so vacant_since is set
        });
    }
}
