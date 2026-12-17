<?php

namespace App\Providers;

use Carbon\CarbonImmutable;
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Fortify\Fortify;
use PDO;
use Pdo\Sqlite;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register application services.
     */
    public function register(): void
    {
        // Authentication is disabled: Fortify must not register any of its
        // routes (login, logout, password reset, two-factor, passkeys).
        Fortify::ignoreRoutes();

        DB::extend('nativephp', function (array $config, string $name): Connection {
            // Only the desktop launcher may create the SQLite file.
            if (PHP_VERSION_ID >= 80400) {
                $config['options'][Sqlite::ATTR_OPEN_FLAGS] = Sqlite::OPEN_READWRITE;
            } else {
                $config['options'][PDO::SQLITE_ATTR_OPEN_FLAGS] = PDO::SQLITE_OPEN_READWRITE;
            }

            $connection = $this->app['db.factory']->make($config, $name);

            // Connect before the first query so migrate --force cannot retry it by creating the file.
            $connection->getPdo();

            return $connection;
        });
    }

    /**
     * Apply the gallery defaults when the application boots.
     */
    public function boot(): void
    {
        $this->configureDefaults();
    }

    /**
     * Configure immutable dates, production safeguards and strict model checks outside production.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Model::shouldBeStrict(! app()->isProduction());
    }
}
