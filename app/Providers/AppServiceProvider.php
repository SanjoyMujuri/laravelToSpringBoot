<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Interfaces\AuthenticationInterface;
use App\Services\AuthenticationService;


use App\Interfaces\SendSmsInterface;
use App\Services\SendSmsService;

use App\Interfaces\UserInterface;
use App\Services\UserService;

use App\Interfaces\DuplicatecheckInterface;
use App\Services\DuplicatecheckService;

use App\Services\ZoneDatabaseManager;

use App\Models\User;
use App\Observers\UserObserver;
use App\Models\AcceptRejectInfo;
use App\Observers\AcceptRejectInfoObserver;
use App\Models\DraftBeneficiaryPersonal;
use App\Observers\DraftBeneficiaryPersonalObserver;
use App\Models\BenRejectDetails;
use App\Observers\BenRejectDetailsObserver;
use App\Models\BeneficiaryPersonal;
use App\Observers\BeneficiaryPersonalObserver;

use App\Facades\ZoneDB;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Illuminate\Support\Facades\Route;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(AuthenticationInterface::class, AuthenticationService::class);

        $this->app->bind(SendSmsInterface::class, SendSmsService::class);

        $this->app->bind(UserInterface::class, UserService::class);

        $this->app->bind(DuplicatecheckInterface::class, DuplicatecheckService::class);

        // Zone-based database connection manager (singleton for per-request caching)
        $this->app->singleton(ZoneDatabaseManager::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //** */
        // URL::forceScheme('https');


        // Force Livewire to use HTTPS
        // Livewire::forceHttps();
        // Important for rappasoft tables
        // For rappasoft tables specifically
// if ($this->app->environment('production')) {
        // \Rappasoft\LaravelLivewireTables\LaravelLivewireTables::forceHttps();
        // }
        //*** */
        // if (mb_strpos(env('APP_URL'), 'https') === 0) {
        //     URL::forceScheme('https');
        // }


        if (mb_strpos(env('APP_URL'), 'https') === 0) {
            URL::forceScheme('https');
        }

        if (!empty(config('app.proxy_url'))) {
            URL::forceRootUrl(config('app.proxy_url'));

            Livewire::setScriptRoute(function ($handle) {
                return Route::get(config('app.proxy_url') . '/livewire/livewire.js', $handle);
            });
        }





        //        URL::forceRootUrl(config('app.url'));


        // User::observe(UserObserver::class);

        if (app()->environment('local', 'staging')) {
            \Illuminate\Support\Facades\Validator::extend('captcha', function ($attribute, $value, $parameters, $validator) {
                return true;
            });
        }
        // URL::forceScheme('https');
        // DB Macros for Zone-Based Raw Queries
        DB::macro('zoneReadTable', function (string $table, ?int $districtId = null) {
            return DB::connection(ZoneDB::getReadConnection($districtId))->table($table);
        });

        DB::macro('zoneWriteTable', function (string $table, ?int $districtId = null) {
            return DB::connection(ZoneDB::getWriteConnection($districtId))->table($table);
        });
    }
}
