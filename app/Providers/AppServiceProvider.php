<?php

namespace App\Providers;

use App\Events\ExampleClassCreated;
use App\Events\ExampleClassDeleted;
use App\Events\ExampleClassUpdated;
use App\Listeners\ExampleClassChangeMailer;
use Illuminate\Support\Facades\Event;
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
        Event::listen(ExampleClassCreated::class, [ExampleClassChangeMailer::class, 'created']);
        Event::listen(ExampleClassUpdated::class, [ExampleClassChangeMailer::class, 'updated']);
        Event::listen(ExampleClassDeleted::class, [ExampleClassChangeMailer::class, 'deleted']);
    }
}
