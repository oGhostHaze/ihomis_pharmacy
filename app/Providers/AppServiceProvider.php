<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        $this->app->singleton(\App\Services\Pharmacy\DispensingClaim::class, function () {
            return new \App\Services\Pharmacy\DispensingClaim(config('dispensing.claim_path'), config('dispensing.claim_seconds', 120));
        });
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        \Livewire\LifecycleManager::registerHydrationMiddleware([
            \App\Support\SubmissionNonce::class => \App\Support\SubmissionNonce::class,
        ]);
        \Livewire\LifecycleManager::registerInitialDehydrationMiddleware([
            \App\Support\SubmissionNonce::class => [\App\Support\SubmissionNonce::class, 'dehydrate'],
        ]);
    }
}
