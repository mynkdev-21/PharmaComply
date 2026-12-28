<?php

namespace App\Providers;

use App\Policies\EntryPolicy;
use App\Services\Setup;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Symfony\Component\Console\Input\ArgvInput;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        if ($this->app->environment('testing')) {
            return;
        }
        config(['session.driver' => 'file', 'cache.default' => 'file', 'queue.default' => 'sync', 'app.debug' => false, 'session.encrypt' => true]);
        // The cache builder exports runtime config to a PHP file. Keep the
        // installer-managed key, database values and installed flag out of it.
        if ($this->app->runningInConsole() && in_array((new ArgvInput)->getFirstArgument(), ['config:cache', 'optimize'], true)) {
            return;
        }
        if (! config('app.key') && is_file(Setup::path()) && ! is_file(Setup::path('key'))) {
            throw new \RuntimeException('Restore the installation key.');
        }
        if (! config('app.key')) {
            config(['app.key' => 'base64:'.Setup::secret('key')]);
        }
        if (is_file(Setup::path())) {
            Setup::connect(decrypt(file_get_contents(Setup::path())));
            config(['installed' => true]);
        }
    }

    public function boot(): void
    {
        RateLimiter::for('login', static function (Request $request): array {
            $email = $request->input('email');
            $email = is_string($email) ? Str::lower(trim($email)) : '';

            return [
                Limit::perMinute(20)->by('ip:'.$request->ip()),
                Limit::perMinute(5)->by('account:'.$request->ip().':'.hash('sha256', $email)),
            ];
        });

        Paginator::useTailwind();
        Gate::define('manage', [EntryPolicy::class, 'manage']);
    }
}
