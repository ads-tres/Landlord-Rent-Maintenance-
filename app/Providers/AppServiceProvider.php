<?php

namespace App\Providers;

use App\Services\Sms\AfroMessageSmsSender;
use App\Services\Sms\LogSmsSender;
use App\Services\Sms\SmsSender;
use App\Support\DateDisplay;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SmsSender::class, function () {
            return match (config('sms.driver')) {
                'afromessage' => new AfroMessageSmsSender(
                    token: (string) config('sms.afromessage.token'),
                    baseUrl: (string) config('sms.afromessage.base_url'),
                    identifierId: config('sms.afromessage.identifier_id'),
                    sender: config('sms.afromessage.sender'),
                ),
                default => new LogSmsSender,
            };
        });
    }

    public function boot(): void
    {
        // SMS costs money: limit login codes per phone and per IP.
        RateLimiter::for('otp', function (Request $request) {
            return [
                Limit::perMinute(1)->by('otp-phone:'.$request->input('phone')),
                Limit::perHour(5)->by('otp-phone-hour:'.$request->input('phone')),
                Limit::perHour(20)->by('otp-ip:'.$request->ip()),
            ];
        });

        // Phones on mobile data share internet addresses, so limits follow the link or the phone
        // number, with a wide limit per address against floods. A plain throttle:60,1 counts all
        // pages together per address: tenants reading their pages would block each other.
        RateLimiter::for('public-page', fn (Request $request) => [
            Limit::perMinute(60)->by($request->path().'|'.$request->ip()),
            Limit::perMinute(600)->by($request->ip()),
        ]);
        RateLimiter::for('tenant-report', fn (Request $request) => [
            Limit::perHour(10)->by($request->path()),
            Limit::perHour(100)->by($request->ip()),
        ]);
        RateLimiter::for('listing-apply', fn (Request $request) => [
            Limit::perHour(5)->by($this->phoneKey($request)),
            Limit::perHour(30)->by($request->ip()),
        ]);
        RateLimiter::for('phone-code', fn (Request $request) => [
            Limit::perMinutes(10, 10)->by($this->phoneKey($request)),
            Limit::perMinutes(10, 100)->by($request->ip()),
        ]);
        RateLimiter::for('listing-report', fn (Request $request) => Limit::perHour(3)->by($request->path().'|'.$request->ip()));
        RateLimiter::for('pay-start', fn (Request $request) => [
            Limit::perMinutes(10, 10)->by($request->path()),
            Limit::perMinutes(10, 100)->by($request->ip()),
        ]);

        RateLimiter::for('waitlist', fn (Request $request) => Limit::perHour(10)->by($request->ip()));

        // Date limits in error messages read like every other date in the app, not 2027-01-31.
        foreach (['after', 'after_or_equal', 'before', 'before_or_equal'] as $rule) {
            Validator::replacer($rule, function (string $message, string $attribute, string $rule, array $parameters, $validator) {
                $limit = $parameters[0];
                $date = match (true) {
                    preg_match('/^\d{4}-\d{2}-\d{2}$/', $limit) === 1 => DateDisplay::forUser($limit, request()->user()),
                    strtotime($limit) === false => $validator->getDisplayableAttribute($limit),
                    default => $limit,
                };

                return str_replace(':date', $date, $message);
            });
        }
    }

    /** The same number typed as 09…, +2519… or 9… counts as one. */
    private function phoneKey(Request $request): string
    {
        $digits = preg_replace('/\D/', '', is_string($phone = $request->input('phone')) ? $phone : '');

        return $digits === '' ? 'ip:'.$request->ip() : 'phone:'.substr($digits, -9);
    }
}
