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
}
