<?php

namespace App\Http\Middleware;

use App\Http\Controllers\Api\V1;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The second owner can do everything with the homes, tenants and money records. Closing the
 * account and the bank account that receives online rent stay with the main owner, and so does
 * adding or removing the second owner (TeamController checks that).
 */
class CoOwnerLimits
{
    /** Controller actions only the main owner may use. */
    public const MAIN_OWNER_ONLY = [
        V1\AccountController::class.'@requestDeletion',
        V1\AccountController::class.'@cancelDeletion',
        V1\OnlineRentController::class.'@show',
        V1\OnlineRentController::class.'@update',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user instanceof User || ! $user->isCoOwner()) {
            return $next($request);
        }

        abort_if($user->removed_at !== null || ! $user->landlord_id, 403, __('team.removed'));
        abort_if(in_array((string) $request->route()?->getActionName(), self::MAIN_OWNER_ONLY, true), 403, __('team.main_owner_only'));

        return $next($request);
    }
}
