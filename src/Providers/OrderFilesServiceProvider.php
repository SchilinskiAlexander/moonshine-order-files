<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineOrderFiles\Providers;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use MoonShine\Contracts\Core\DependencyInjection\CoreContract;
use MoonShine\Laravel\DependencyInjection\MoonShineConfigurator;
use SchilinskiAlexander\MoonShineOrderFiles\Console\PruneOrderFilesCommand;
use SchilinskiAlexander\MoonShineOrderFiles\Listeners\OpenProofForOrder;
use SchilinskiAlexander\MoonShineOrderFiles\Models\OrderFile;
use SchilinskiAlexander\MoonShineOrderFiles\MoonShine\OrderFileResource;
use SchilinskiAlexander\MoonShineOrderFiles\MoonShine\ProofResource;
use SchilinskiAlexander\MoonShineOrderFiles\OrderFilesAdminExtension;
use SchilinskiAlexander\MoonShineOrderFiles\OrderFilesMailSection;
use SchilinskiAlexander\MoonShineOrderFiles\OrderProofsAdminExtension;
use SchilinskiAlexander\MoonShineShop\Channels\ChannelRegistry;
use SchilinskiAlexander\MoonShineShop\Contracts\MailSectionProvider;
use SchilinskiAlexander\MoonShineShop\Contracts\OrderAdminExtension;
use SchilinskiAlexander\MoonShineShop\Events\OrderPlaced;
use SchilinskiAlexander\MoonShineShop\Models\Order;

final class OrderFilesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../../config/moonshine-order-files.php', 'moonshine-order-files');

        $this->app->tag([OrderFilesAdminExtension::class, OrderProofsAdminExtension::class], OrderAdminExtension::TAG);
        $this->app->tag([OrderFilesMailSection::class], MailSectionProvider::TAG);
    }

    /**
     * @param  CoreContract<MoonShineConfigurator>  $core
     */
    public function boot(CoreContract $core): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../../database/migrations');
        $this->loadTranslationsFrom(__DIR__.'/../../lang', 'moonshine-order-files');
        $this->loadViewsFrom(__DIR__.'/../../resources/views', 'moonshine-order-files');
        $this->loadRoutesFrom(__DIR__.'/../../routes/web.php');
        $this->registerProofRoutes();

        // Korrekturabzug: erste Version bei Bestellungen mit Kennzeichen.
        Event::listen(OrderPlaced::class, OpenProofForOrder::class);

        // Relation Order::designFiles() für Admin und Frontend.
        Order::resolveRelationUsing('designFiles', static fn (Order $order): HasMany => $order->hasMany(OrderFile::class));

        // Downloads in der Bestellansicht (Bestätigungsseite, Kundenkonto).
        // array_unique: Bei gecachter Config (config:cache) steht der Eintrag schon drin.
        config(['moonshine-shop.order_view_partials' => array_values(array_unique([
            ...(array) config('moonshine-shop.order_view_partials', []),
            'moonshine-order-files::partials.order-files',
            'moonshine-order-files::partials.proof-hint',
        ]))]);

        // Abgelaufene Dateien nach Ende der Freischalt-Frist täglich löschen.
        $this->callAfterResolving(Schedule::class, static function (Schedule $schedule): void {
            $schedule->command('order-files:prune')->dailyAt('03:30')->withoutOverlapping();
        });

        if ($this->app->runningInConsole()) {
            $this->commands([PruneOrderFilesCommand::class]);

            $this->publishes([
                __DIR__.'/../../config/moonshine-order-files.php' => config_path('moonshine-order-files.php'),
            ], 'moonshine-order-files-config');

            $this->publishes([
                __DIR__.'/../../lang' => $this->app->langPath('vendor/moonshine-order-files'),
            ], 'moonshine-order-files-lang');
        }

        $core->resources([
            OrderFileResource::class,
            ProofResource::class,
        ]);
    }

    /**
     * Seite des Korrekturabzugs in jedem Shop-Kanal (Präfix und Routennamen des Kanals).
     */
    private function registerProofRoutes(): void
    {
        if (! (bool) config('moonshine-shop.routes.enabled', true) || $this->app->routesAreCached()) {
            return;
        }

        foreach ($this->app->make(ChannelRegistry::class)->forRouting() as $channel) {
            Route::middleware(['web', 'shop.channel:'.$channel->key, ...$channel->middleware, ...$channel->storefrontMiddleware])
                ->prefix($channel->prefix)
                ->name($channel->routeName.'.')
                ->group(__DIR__.'/../../routes/proofs.php');
        }
    }
}
