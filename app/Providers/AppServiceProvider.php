<?php

namespace App\Providers;

use App\Flags\FlagEvaluator;
use App\Flags\FlagManager;
use App\Flags\FlagStore;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(FlagStore::class, fn ($app) => new FlagStore($app->make(Repository::class)));
        $this->app->singleton(FlagEvaluator::class);
        $this->app->singleton(FlagManager::class);
    }

    public function boot(): void
    {
        // @feature('key') ... @else ... @endfeature
        Blade::if('feature', fn (string $key) => app(FlagManager::class)->active($key));

        // @flagsScript prints window.FEATURE_FLAGS for the current user, read by public/js/flags.js
        Blade::directive('flagsScript', fn () => '<?php echo app(\App\Flags\FlagScript::class)->render(); ?>');
    }
}
