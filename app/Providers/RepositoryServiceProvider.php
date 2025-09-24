<?php

namespace App\Providers;

use App\Models\Route;
use Illuminate\Support\ServiceProvider;
use App\Repositories\Interfaces\Auth\AuthInterface;
use App\Repositories\Repository\Auth\AuthRepository;
use App\Repositories\Interfaces\Route\RouteInterface;
use App\Repositories\Repository\Route\RouteRepository;

class RepositoryServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     *
     * @return void
     */
    public function register()
    {
        $this->app->bind(AuthInterface::class, AuthRepository::class);
        $this->app->bind(RouteInterface::class, RouteRepository::class);
    }

    /**
     * Bootstrap services.
     *
     * @return void
     */
    public function boot()
    {
        //
    }
}
