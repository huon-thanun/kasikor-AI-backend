<?php

namespace App\Providers;

use App\Services\Ai\DiseasePredictor;
use App\Services\Ai\FakePredictor;
use App\Services\Ai\HttpPredictor;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(DiseasePredictor::class, function (): DiseasePredictor {
            $driver = config('ai.predictor', 'fake');

            if ($driver === 'http') {
                return new HttpPredictor(
                    url: is_string(config('ai.predictor_url')) ? config('ai.predictor_url') : null,
                    apiKey: is_string(config('ai.predictor_api_key')) ? config('ai.predictor_api_key') : null,
                    timeoutSeconds: (int) config('ai.timeout', 15),
                );
            }

            return new FakePredictor;
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        RateLimiter::for('scans', function (Request $request): Limit {
            return Limit::perMinute(20)->by((string) ($request->user()?->getKey() ?? $request->ip()));
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
