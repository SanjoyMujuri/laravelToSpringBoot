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
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        User::observe(UserObserver::class);

        URL::forceScheme('https');
        if (app()->environment('local', 'staging')) {
            \Illuminate\Support\Facades\Validator::extend('captcha', function ($attribute, $value, $parameters, $validator) {
                return true;
            });
        }
    }
}
