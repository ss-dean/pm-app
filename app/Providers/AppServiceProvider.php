<?php

namespace App\Providers;

use App\Models\Project;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewInstance;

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
        View::composer('layouts.app', function (ViewInstance $view): void {
            $routeProject = Route::current()?->parameter('project');

            $view->with(
                'currentProject',
                $routeProject instanceof Project ? $routeProject : null,
            );
        });
    }
}
