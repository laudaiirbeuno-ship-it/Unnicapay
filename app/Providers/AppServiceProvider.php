<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\RateLimiter;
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
        $this->ensureRuntimeDirectoriesAreWritable();

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });
    }

    /**
     * Evita falhas de tempnam()/Blade em ambientes com TMPDIR inválido ou sem permissão.
     */
    private function ensureRuntimeDirectoriesAreWritable(): void
    {
        $directories = [
            storage_path('framework/cache'),
            storage_path('framework/cache/data'),
            storage_path('framework/sessions'),
            storage_path('framework/views'),
            storage_path('framework/testing'),
            storage_path('framework/tmp'),
        ];

        foreach ($directories as $directory) {
            if (! File::exists($directory)) {
                File::makeDirectory($directory, 0755, true);
            }
        }

        $tmpDir = storage_path('framework/tmp');
        if (is_dir($tmpDir) && is_writable($tmpDir)) {
            @ini_set('sys_temp_dir', $tmpDir);
            @putenv('TMPDIR='.$tmpDir);
            @putenv('TMP='.$tmpDir);
            @putenv('TEMP='.$tmpDir);
        }
    }
}
