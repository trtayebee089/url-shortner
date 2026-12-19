<?php

use App\Http\Middleware\ApplyPlatformSettings;
use App\Http\Middleware\EnsurePlanAllowsApi;
use App\Http\Middleware\EnsureActiveAccount;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureManagementPermission;
use App\Http\Middleware\EnsureSuperAdmin;
use App\Http\Middleware\ResolveLinkCreator;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Laravel\Sanctum\Http\Middleware\CheckForAnyAbility;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->api(prepend: [ApplyPlatformSettings::class], append: [EnsurePlanAllowsApi::class]);
        $middleware->append(SecurityHeaders::class);
        $trustedProxies = array_values(array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXIES', '')))));
        if ($trustedProxies !== []) {
            $middleware->trustProxies(at: $trustedProxies);
        }
        $middleware->alias(['management.permission' => EnsureManagementPermission::class, 'superadmin' => EnsureSuperAdmin::class, 'active' => EnsureActiveAccount::class, 'admin' => EnsureAdmin::class, 'abilities' => CheckAbilities::class, 'ability' => CheckForAnyAbility::class, 'link.creator' => ResolveLinkCreator::class]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*') || $request->expectsJson());
    })->create();
