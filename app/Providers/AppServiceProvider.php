<?php

namespace App\Providers;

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
        // IndexNow (Bing): beri tahu halaman publik mana yang berubah
        $pagesByModel = [
            \App\Models\Event::class => ['/'],
            \App\Models\Gallery::class => ['/', '/gallery'],
            \App\Models\CellSchedule::class => ['/', '/cells'],
        ];
        foreach ($pagesByModel as $model => $paths) {
            $notify = fn () => \App\Services\IndexNow::queue(...$paths);
            $model::saved($notify);
            $model::deleted($notify);
        }
    }
}
