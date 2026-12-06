<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\ServiceProvider;
use Inertia\Inertia;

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
        // Lazy loading, asignación masiva y atributos inexistentes fallan en
        // local y en tests; en producción no.
        Model::shouldBeStrict(! $this->app->isProduction());

        // El panel es privado: no necesita SSR ni que lo indexen.
        Inertia::withoutSsr(['panel', 'panel/*']);

        $this->configureRateLimiting();
        $this->configureHealthCheck();
    }

    /**
     * API de gestoría: 600 peticiones por minuto y clave.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('office', fn (Request $request) => Limit::perMinute(600)->by(
            $request->hasHeader('X-Api-Key') ? hash('sha256', (string) $request->header('X-Api-Key')) : $request->ip()
        ));
    }

    /**
     * /up (healthcheck de Docker y Dokploy) comprueba también MySQL y Redis:
     * si falla alguno devuelve 500 y el contenedor se marca como unhealthy.
     */
    private function configureHealthCheck(): void
    {
        Event::listen(DiagnosingHealth::class, function (): void {
            DB::connection()->select('select 1');

            if (in_array('redis', [config('cache.default'), config('queue.default')], true)) {
                Redis::connection()->ping();
            }
        });
    }
}
