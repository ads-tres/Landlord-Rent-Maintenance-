<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_LANDLORD = 'landlord';

    /** Works on a landlord's data with limited rights (logs payments, handles repairs). */
    public const ROLE_CARETAKER = 'caretaker';

    public const MAX_CARETAKERS = 5;

    /**
     * Shares a landlord's account (a husband or wife, a business partner) with their own login.
     * Same rights over the homes; CoOwnerLimits lists what stays with the main owner.
     */
    public const ROLE_CO_OWNER = 'co_owner';

    public const MAX_CO_OWNERS = 1;

    /** Runs the pilot: admin panel only, never sees the landlord API data of others. */
    public const ROLE_ADMIN = 'admin';

    protected $fillable = ['phone', 'name', 'id_number', 'address', 'email', 'locale', 'calendar_pref', 'sms_reminders', 'push_enabled', 'online_rent_enabled', 'role', 'is_pilot', 'pilot_started_on', 'phone_verified_at'];

    protected $attributes = ['push_enabled' => true];

    protected $hidden = ['id_number'];

    protected function casts(): array
    {
        return [
            'phone_verified_at' => 'datetime',
            'sms_reminders' => 'boolean',
            'push_enabled' => 'boolean',
            'is_pilot' => 'boolean',
            'pilot_started_on' => 'immutable_date',
            'online_rent_enabled' => 'boolean',
            'removed_at' => 'datetime',
            'onboarding_dismissed_at' => 'datetime',
            'deletion_requested_at' => 'datetime',
            'id_number' => 'encrypted',
        ];
    }

    /** The landlord whose data this user works on: themself, or the main owner for a caretaker or second owner. */
    public function landlordId(): int
    {
        return $this->landlord_id ?? $this->id;
    }

    public function isCaretaker(): bool
    {
        return $this->role === self::ROLE_CARETAKER;
    }

    public function isCoOwner(): bool
    {
        return $this->role === self::ROLE_CO_OWNER;
    }

    /** Works in someone else's account: a caretaker or the second owner. */
    public function isMember(): bool
    {
        return $this->isCaretaker() || $this->isCoOwner();
    }

    /** The landlord a caretaker works for, or the main owner for a second owner. */
    public function employer(): BelongsTo
    {
        return $this->belongsTo(self::class, 'landlord_id');
    }

    /** The landlord in whose name this user acts (settings, online rent, sender name). */
    public function actingLandlord(): self
    {
        return $this->isMember() && $this->employer ? $this->employer : $this;
    }

    /** A landlord's caretakers. */
    public function team(): HasMany
    {
        return $this->hasMany(self::class, 'landlord_id')->where('role', self::ROLE_CARETAKER);
    }

    /** The second owner, if the landlord added one. */
    public function coOwners(): HasMany
    {
        return $this->hasMany(self::class, 'landlord_id')->where('role', self::ROLE_CO_OWNER);
    }

    /** Everyone with access to this landlord's account: caretakers and the second owner. */
    public function members(): HasMany
    {
        return $this->hasMany(self::class, 'landlord_id')
            ->whereIn('role', [self::ROLE_CARETAKER, self::ROLE_CO_OWNER])
            ->whereNull('removed_at');
    }

    public function devices(): HasMany
    {
        return $this->hasMany(DeviceToken::class);
    }

    public function payoutAccount(): HasOne
    {
        return $this->hasOne(PayoutAccount::class, 'landlord_id')->withoutGlobalScopes();
    }

    /** Online rent works for this landlord: Chapa configured, payout account active, switched on. */
    public function acceptsOnlineRent(): bool
    {
        return filled(config('chapa.secret_key'))
            && $this->online_rent_enabled
            && (bool) $this->payoutAccount?->isActive();
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class, 'landlord_id');
    }

    public function tenants(): HasMany
    {
        return $this->hasMany(Tenant::class, 'landlord_id');
    }

    public function telegramLink(): MorphOne
    {
        return $this->morphOne(TelegramLink::class, 'linkable')->whereNotNull('consented_at');
    }
}
