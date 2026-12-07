<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        if (
            app()->environment('production') ||
            request()->header('x-forwarded-proto') === 'https'
        ) {
            URL::forceScheme('https');
        }

        if (isset($_ENV['VERCEL']) || getenv('VERCEL')) {
            if (!is_dir('/tmp/dompdf')) {
                @mkdir('/tmp/dompdf', 0755, true);
            }
            Config::set('dompdf.options.font_dir', '/tmp/dompdf');
            Config::set('dompdf.options.font_cache', '/tmp/dompdf');
            Config::set('dompdf.options.temp_dir', '/tmp/dompdf');
        }
    }
}
