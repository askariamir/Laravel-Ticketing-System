<?php

namespace App\Providers;

use App\Contracts\TicketDeliveryStrategy;
use App\Services\Delivery\MockTicketDeliveryStrategy;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(TicketDeliveryStrategy::class, function (Application $app): TicketDeliveryStrategy {
            $strategy = config('services.ticket_delivery.strategy');

            if ($strategy === 'mock') {
                return $app->make(MockTicketDeliveryStrategy::class);
            }

            return $app->make($strategy);
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
