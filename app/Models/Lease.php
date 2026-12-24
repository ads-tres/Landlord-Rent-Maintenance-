<?php

namespace App\Models;

use App\Models\Concerns\BelongsToLandlord;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Str;

class Lease extends Model
{
    use BelongsToLandlord, HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_ENDED = 'ended';

    protected $fillable = [
        'unit_id', 'tenant_id', 'start_date', 'end_date', 'terminated_on', 'monthly_rent', 'deposit',
        'due_day', 'due_calendar', 'first_charge_period', 'condition_notes', 'extra_terms', 'registered_at', 'registration_number', 'registration_office', 'status', 'repair_token', 'pay_token', 'portal_token',
    ];

    protected $attributes = [
        'deposit' => 0,
        'due_day' => 1,
        'due_calendar' => 'gregorian',
        'status' => self::STATUS_ACTIVE,
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'terminated_on' => 'date',
            'registered_at' => 'datetime',
            'monthly_rent' => 'integer',
            'deposit' => 'integer',
            'due_day' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Lease $lease) {
            $lease->repair_token ??= static::newRepairToken();
            $lease->pay_token ??= static::newRepairToken();
            $lease->portal_token ??= static::newRepairToken();
        });
    }

    public static function newRepairToken(): string
    {
        do {
            $token = Str::lower(Str::random(10));
        } while (static::query()->withoutGlobalScopes()
            ->where(fn ($q) => $q->where('repair_token', $token)->orWhere('pay_token', $token)->orWhere('portal_token', $token))
            ->exists());

        return $token;
    }

    public function repairUrl(): ?string
    {
        return $this->repair_token ? route('repairs.public.show', $this->repair_token) : null;
    }

    /** Days after a lease ends that the tenant page stays open (read-only) for receipts and the statement. */
    public const PORTAL_DAYS_AFTER_END = 90;

    /** The tenant's own page: balance, payments, repairs, announcements. Null once it has closed. */
    public function portalUrl(): ?string
    {
        return $this->portal_token && $this->portalOpen() ? route('portal.show', $this->portal_token) : null;
    }

    public function portalOpen(): bool
    {
        if ($this->status === self::STATUS_ACTIVE) {
            return true;
        }
        if ($this->status !== self::STATUS_ENDED) {
            return false;
        }
        $ended = $this->terminated_on ?? $this->end_date;

        return $ended->copy()->addDays(self::PORTAL_DAYS_AFTER_END)->isFuture() || $ended->copy()->addDays(self::PORTAL_DAYS_AFTER_END)->isToday();
    }

    /** Tenant's online rent page, shown only when the landlord has online rent on. */
    public function payUrl(): ?string
    {
        return $this->pay_token ? route('pay.show', $this->pay_token) : null;
    }

    public function maintenanceRequests(): HasMany
    {
        return $this->hasMany(MaintenanceRequest::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('status', self::STATUS_ACTIVE);
    }

    /** Active leases ending within the next $days days, or already past their end and neither renewed nor ended. */
    public function scopeEndingWithin(Builder $query, int $days): void
    {
        $query->active()->where('end_date', '<=', today()->addDays($days));
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function moveOut(): HasOne
    {
        return $this->hasOne(MoveOut::class);
    }

    /** Photos of the signed agreement. */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    /** Active and not yet registered with the woreda or sub-city office. */
    public function scopeUnregistered(Builder $query): void
    {
        $query->active()->whereNull('registered_at');
    }

    public function renewals(): HasMany
    {
        return $this->hasMany(LeaseRenewal::class);
    }

    public function charges(): HasMany
    {
        return $this->hasMany(Charge::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function rentChanges(): HasMany
    {
        return $this->hasMany(RentChange::class);
    }
}
