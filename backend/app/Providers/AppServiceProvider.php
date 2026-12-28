<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(120)->by(
                $request->user()?->id ? 'user:'.$request->user()->id : 'ip:'.$request->ip()
            );
        });

        RateLimiter::for('register', function (Request $request) {
            return Limit::perMinute(5)->by('register:'.$request->ip());
        });

        RateLimiter::for('login', function (Request $request) {
            $email = is_string($request->input('email'))
                ? strtolower(trim($request->input('email')))
                : '';

            $limits = [
                Limit::perMinute(10)->by($email.'|'.$request->ip()),
                Limit::perMinute(60)->by($request->ip()),
            ];

            if ($email !== '') {
                $limits[] = Limit::perMinute(30)->by('login-email:'.$email);
            }

            return $limits;
        });

        RateLimiter::for('portal-booking', function (Request $request) {
            $key = $request->user()?->id ? 'portal-booking:'.$request->user()->id : 'portal-booking:ip:'.$request->ip();

            return Limit::perMinute(10)->by($key);
        });

        RateLimiter::for('portal-chat', function (Request $request) {
            $key = $request->user()?->id ? 'portal-chat:'.$request->user()->id : 'portal-chat:ip:'.$request->ip();
            $maxPerMinute = $request->hasFile('attachment') ? 10 : 20;

            return Limit::perMinute($maxPerMinute)->by($key);
        });

        RateLimiter::for('staff-upload', function (Request $request) {
            $key = $request->user()?->id ? 'staff-upload:'.$request->user()->id : 'staff-upload:ip:'.$request->ip();
            $hasFiles = $request->hasFile('attachment') || $request->hasFile('attachment_files');

            return Limit::perMinute($hasFiles ? 20 : 60)->by($key);
        });

        RateLimiter::for('password-change', function (Request $request) {
            $key = $request->user()?->id ? 'password-change:'.$request->user()->id : 'password-change:ip:'.$request->ip();

            return Limit::perMinute(5)->by($key);
        });

        RateLimiter::for('ai-assistant', function (Request $request) {
            $key = $request->user()?->id ? 'ai-assistant:'.$request->user()->id : 'ai-assistant:ip:'.$request->ip();

            return Limit::perMinute(10)->by($key);
        });

        RateLimiter::for('ai-insight', function (Request $request) {
            $key = $request->user()?->id ? 'ai-insight:'.$request->user()->id : 'ai-insight:ip:'.$request->ip();

            return Limit::perMinute(15)->by($key);
        });

        RateLimiter::for('email-verification', function (Request $request) {
            $key = $request->user()?->id
                ? 'email-verification:'.$request->user()->id
                : 'email-verification:ip:'.$request->ip();

            return Limit::perMinute(3)->by($key);
        });

        RateLimiter::for('email-verify-confirm', function (Request $request) {
            return Limit::perMinute(10)->by('email-verify-confirm:ip:'.$request->ip());
        });

        RateLimiter::for('forgot-password', function (Request $request) {
            $email = is_string($request->input('email'))
                ? strtolower(trim($request->input('email')))
                : '';

            return [
                Limit::perMinute(3)->by('forgot-password:'.$email.'|'.$request->ip()),
                Limit::perMinute(15)->by('forgot-password:ip:'.$request->ip()),
            ];
        });

        RateLimiter::for('reset-password', function (Request $request) {
            $email = is_string($request->input('email'))
                ? strtolower(trim($request->input('email')))
                : '';

            return [
                Limit::perMinute(5)->by('reset-password:'.$email.'|'.$request->ip()),
                Limit::perMinute(20)->by('reset-password:ip:'.$request->ip()),
            ];
        });
    }
}
