<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

use App\Models\Category;
use App\Models\Order;
use App\Observers\OrderObserver;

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
        Paginator::useBootstrap();
        
        Order::observe(OrderObserver::class);

        // Statistiche manuali: solo nel footer, senza richieste esterne.
        View::composer('footer', function ($view) {
            $stats = null;
            if (config('trustpilot_footer.show_rating', false)) {
                try {
                    $stats = \Illuminate\Support\Facades\DB::table('trustpilot_stats')
                        ->where('status', 'verified')
                        ->whereNotNull('verified_at')
                        ->orderByDesc('id')
                        ->first(['trust_score', 'total_reviews', 'verified_at']);
                    if ($stats && (!is_numeric($stats->trust_score) ||
                        $stats->trust_score < 0 || $stats->trust_score > 5 ||
                        (int) $stats->total_reviews < 1)) {
                        $stats = null;
                    }
                } catch (\Throwable $e) {
                    // Un problema con le statistiche non deve bloccare il negozio.
                    Log::warning('Trustpilot footer: statistiche non disponibili', [
                        'type' => get_class($e),
                    ]);
                }
            }
            $view->with('footerTrustpilotStats', $stats);
        });

        View::composer('*', function ($view) {
            $categories = Category::orderBy('name')->get();

            $view->with('navbarCategories', $categories);
        });
    }
}
