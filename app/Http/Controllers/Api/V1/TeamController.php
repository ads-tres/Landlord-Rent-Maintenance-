<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\SmsMessage;
use App\Models\TelegramLink;
use App\Models\User;
use App\Rules\EthiopianPhone;
use App\Services\Sms\SmsNotifier;
use App\Support\PhoneNumber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** People who share the landlord's account: caretakers and a second owner. Invite by phone, list, remove. */
class TeamController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json(['data' => $request->user()->actingLandlord()->members()
            ->orderByDesc('role') // the second owner first
            ->orderBy('name')
            ->get()
            ->map(fn (User $u) => $this->present($u))]);
    }

    /** POST /team {phone, name, role?: caretaker|co_owner} — texts them how to log in. */
    public function store(Request $request, SmsNotifier $sms): JsonResponse
    {
        $actor = $request->user();
        $landlord = $actor->actingLandlord();
        if (is_string($request->input('phone')) && ($p = PhoneNumber::normalize($request->input('phone')))) {
            $request->merge(['phone' => $p]);
        }
        $data = $request->validate([
            'phone' => ['required', new EthiopianPhone],
            'name' => ['required', 'string', 'max:100'],
            'role' => ['sometimes', Rule::in([User::ROLE_CARETAKER, User::ROLE_CO_OWNER])],
        ]);
        $role = $data['role'] ?? User::ROLE_CARETAKER;
        $coOwner = $role === User::ROLE_CO_OWNER;
        abort_if($coOwner && $actor->isCoOwner(), 403, __('team.main_owner_only'));
        $phone = $data['phone'];
        if ($phone === $actor->phone) {
            throw ValidationException::withMessages(['phone' => __('team.is_you')]);
        }
        $user = User::query()->where('phone', $phone)->first();
        if ($user && ! ($user->isMember() && ($user->landlord_id === $landlord->id || $user->removed_at))) {
            // Already a landlord (or active in someone else's account): one account, one role.
            throw ValidationException::withMessages(['phone' => __('team.phone_taken')]);
        }
        if ($user && $user->removed_at === null && $user->role !== $role) {
            // A tap on the wrong button must not give a caretaker an owner's rights, or take them away.
            throw ValidationException::withMessages(['phone' => __('team.other_role')]);
        }
        if ($coOwner && $landlord->coOwners()->whereNull('removed_at')->where('phone', '!=', $phone)->count() >= User::MAX_CO_OWNERS) {
            throw ValidationException::withMessages(['phone' => __('team.has_co_owner')]);
        }
        if (! $coOwner && $landlord->team()->whereNull('removed_at')->where('phone', '!=', $phone)->count() >= User::MAX_CARETAKERS) {
            throw ValidationException::withMessages(['phone' => __('team.too_many', ['max' => User::MAX_CARETAKERS])]);
        }

        $user ??= new User(['phone' => $phone]);
        $user->forceFill([
            'name' => $data['name'],
            'role' => $role,
            'landlord_id' => $landlord->id,
            'removed_at' => null,
            'locale' => $user->locale ?? $landlord->locale,
            'calendar_pref' => $landlord->calendar_pref,
        ])->save();

        $sms->queue($landlord->id, $phone, SmsMessage::KIND_TEAM_INVITE, __($coOwner ? 'sms.co_owner_invite' : 'sms.team_invite', [
            'landlord' => $actor->name ?: $landlord->name ?: $landlord->phone,
            'app' => config('app.name'),
        ], $user->locale ?: 'am'), $user);

        return response()->json(['data' => $this->present($user)], 201);
    }

    /** DELETE /team/{id} — access ends at once: their sessions are signed out. */
    public function destroy(Request $request, int $member): Response
    {
        $user = $request->user()->actingLandlord()->members()->findOrFail($member);
        abort_if($user->isCoOwner() && $request->user()->isCoOwner(), 403, __('team.main_owner_only'));
        DB::transaction(function () use ($user) {
            $user->forceFill(['removed_at' => now()])->save();
            $user->tokens()->delete();
            // No more alerts on their phone or Telegram either.
            $user->devices()->delete();
            TelegramLink::query()->where('linkable_type', $user->getMorphClass())->where('linkable_id', $user->id)->delete();
        });

        return response()->noContent();
    }

    private function present(User $u): array
    {
        return ['id' => $u->id, 'name' => $u->name, 'phone' => $u->phone, 'role' => $u->role, 'joined' => $u->phone_verified_at !== null];
    }
}
