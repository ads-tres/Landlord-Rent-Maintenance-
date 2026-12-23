<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A payment from a landlord for using the app (not rent). Entered by an admin; landlords
 * don't see it in the app.
 */
class LandlordFee extends Model
{
    protected $fillable = ['landlord_id', 'paid_on', 'amount', 'months', 'reference'];

    protected function casts(): array
    {
        return ['paid_on' => 'immutable_date', 'amount' => 'integer', 'months' => 'integer'];
    }

    /** The first price being tested, in santim per month. Null above 15 homes: agreed with the landlord. */
    public static function monthlyPrice(int $homes): ?int
    {
        return match (true) {
            $homes <= 5 => 199_00,
            $homes <= 15 => 399_00,
            default => null,
        };
    }
}
