<?php

namespace App\Providers;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Throwable;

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
        Paginator::defaultView('components.erp-pagination');
        Paginator::defaultSimpleView('components.erp-pagination');

        if (! $this->app->runningInConsole() && ! $this->app->runningUnitTests()) {
            $this->syncSchemaAndCachesOnce();
        }
    }

    /**
     * On shared hosting without SSH access, run pending migrations and clear stale
     * bootstrap caches once per migration set on the first web request.
     */
    private function syncSchemaAndCachesOnce(): void
    {
        $migrationFiles = glob(database_path('migrations/*.php')) ?: [];
        sort($migrationFiles);
        $signature = sha1(implode('|', array_map(
            static fn (string $file) => basename($file) . ':' . @filemtime($file),
            $migrationFiles
        )));

        $lockFile = storage_path('framework/schema_sync.lock');
        if (is_file($lockFile) && trim((string) @file_get_contents($lockFile)) === $signature) {
            return;
        }

        try {
            Artisan::call('optimize:clear');
            Artisan::call('migrate', ['--force' => true]);

            @mkdir(dirname($lockFile), 0755, true);
            @file_put_contents($lockFile, $signature);
        } catch (Throwable $e) {
            Log::warning('Auto schema sync skipped: ' . $e->getMessage());
            try {
                if (! Schema::hasTable('plan_features')) {
                    Schema::create('plan_features', function (Blueprint $table) {
                        $table->id();
                        $table->unsignedBigInteger('plan_id')->index();
                        $table->string('name')->nullable();
                        $table->string('feature')->nullable();
                        $table->boolean('is_included')->default(true);
                        $table->timestamps();
                    });
                }
            } catch (Throwable) {
                // Ignore if DB is unreachable during boot.
            }
        }
    }
}
