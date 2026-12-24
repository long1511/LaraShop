<?php

namespace App\Providers;

use App\Support\Money;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewInstance;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Outside production, lazy loading throws: any N+1 query fails the tests immediately
        Model::preventLazyLoading(! $this->app->isProduction());
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());

        // 60 requests/minute per user (or per IP for guests)
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(60)->by($request->user()?->id ?: $request->ip()));

        // Brute-force protection: 5 login attempts per minute per email + IP
        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(5)->by(strtolower((string) $request->input('email')).'|'.$request->ip()));

        // Checkout is expensive (row locks): 10 per minute per user
        RateLimiter::for('checkout', fn (Request $request) => Limit::perMinute(10)->by($request->user()?->id ?: $request->ip()));

        // Payment webhooks come from the provider's servers: generous, but still bounded per IP
        RateLimiter::for('webhooks', fn (Request $request) => Limit::perMinute(300)->by($request->ip()));

        // Cart badge in the header: one cheap SUM query, only for signed-in users
        View::composer('layouts.app', function (ViewInstance $view) {
            $user = auth()->user();
            $view->with('cartCount', $user ? (int) $user->cartItems()->sum('quantity') : 0);
        });

        // Own pagination markup (styled in public/css/app.css), independent of framework view names
        Paginator::defaultView('partials.pagination');

        Blade::directive('vnd', fn (string $expression) => '<?php echo e('.Money::class."::format({$expression})); ?>");
    }
}
