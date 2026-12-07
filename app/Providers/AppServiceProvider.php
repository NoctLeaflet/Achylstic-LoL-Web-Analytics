<?php

namespace App\Providers;

use App\Services\Admin\AdminOverview;
use App\Services\Backup\DatabaseBackup;
use App\Services\Predictions\Predictions;
use App\Services\Riot\KeyHealth;
use App\Services\Stats\PlayerPalette;
use App\Services\Sync\SchedulerHeartbeat;
use App\Services\Sync\SyncStatus;
use App\Services\Wallet\Loans;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // One palette per request so every chart colours the same player the same way.
        $this->app->scoped(PlayerPalette::class);

        // One instance per process, so a successful request clears a stored key rejection only once.
        $this->app->singleton(KeyHealth::class);

        // Bank Poro remembers who the "Penghoetang" is, so lists do not ask the database per row.
        $this->app->scoped(Loans::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // The weekly prediction popup is included on several pages; it loads its own data.
        View::composer('partials.prediction', fn ($view) => $view->with('prediction', app(Predictions::class)->panel(auth('member')->user())));

        // The admin banner is on every admin page; the Player page already passes its own health cards.
        View::composer('admin._banner', function ($view) {
            if (array_key_exists('health', $view->getData())) {
                return;
            }

            $heartbeat = app(SchedulerHeartbeat::class);
            $scheduler = ['alive' => $heartbeat->alive(), 'last' => $heartbeat->lastBeat()];

            $view->with('health', app(AdminOverview::class)->health(
                $scheduler,
                app(KeyHealth::class)->rejection(),
                app(SyncStatus::class)->get(),
                app(DatabaseBackup::class)->latest(),
            ));
        });
    }
}
