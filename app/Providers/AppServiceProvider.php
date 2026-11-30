<?php

namespace App\Providers;

use App\Models\Report;
use App\Policies\ReportPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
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
        Gate::policy(Report::class, ReportPolicy::class);

        Carbon::macro('toWib', function () {
            /** @var Carbon $this */
            return $this->copy()->setTimezone(config('app.display_timezone', 'Asia/Jakarta'));
        });

        Carbon::macro('formatWib', function (string $format = 'd M Y, H:i') {
            /** @var Carbon $this */
            return $this->toWib()->translatedFormat($format) . ' WIB';
        });

        RateLimiter::for('register', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });
    }
}
