<?php

namespace App\Providers;

use App\Facades\ZoneDB;
use App\Interfaces\AuthenticationInterface;
use App\Interfaces\DuplicatecheckInterface;
use App\Interfaces\SendSmsInterface;
use App\Interfaces\UserInterface;
use App\Models\User;
use App\Observers\UserObserver;
use App\Services\AuthenticationService;
use App\Services\DuplicatecheckService;
use App\Services\SendSmsService;
use App\Services\UserService;
use App\Services\ZoneDatabaseManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ServiceProvider;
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
        // *** */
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
            Validator::extend('captcha', function ($attribute, $value, $parameters, $validator) {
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

        DB::connection()->statement(
        "SET application_name = 'Annapurna-Laravel-Web'"
        );
        DB::connection('zone1_write')->statement("SET application_name = 'Annapurna-Laravel-Web-z1-w'");
        DB::connection('zone1_read')->statement("SET application_name = 'Annapurna-Laravel-Web-z1-r'");
        DB::connection('zone2_write')->statement("SET application_name = 'Annapurna-Laravel-Web-z2-w'");
        DB::connection('zone2_read')->statement("SET application_name = 'Annapurna-Laravel-Web-z2-r'");
        DB::connection('psql_mis')->statement("SET application_name = 'Annapurna-Laravel-Web-mis'");
        DB::connection('psql_conRead')->statement("SET application_name = 'Annapurna-Laravel-Web-con-r'");
        DB::connection('psql_conWrite')->statement("SET application_name = 'Annapurna-Laravel-Web-con-w'");
        DB::connection('auth_read')->statement("SET application_name = 'Annapurna-Laravel-Web-auth-r'");
        DB::connection('auth_write')->statement("SET application_name = 'Annapurna-Laravel-Web-auth-w'");        
    }
}
