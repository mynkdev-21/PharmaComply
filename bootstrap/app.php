<?php

use App\Http\Middleware\AuthenticateSession;
use App\Http\Middleware\SessionSecurity;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(headers: Request::HEADER_X_FORWARDED_PROTO | Request::HEADER_X_FORWARDED_FOR);
        $middleware->alias(['auth.session' => AuthenticateSession::class]);
        $middleware->append(SessionSecurity::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Connection and query messages can contain account names or bound values.
        $exceptions->report(function (PDOException $exception) {
            Log::error('Database operation failed.', [
                'sqlstate' => preg_match('/^[A-Z0-9]{5}$/D', (string) $exception->getCode()) ? $exception->getCode() : 'unknown',
            ]);

            return false;
        });
    })->create();
