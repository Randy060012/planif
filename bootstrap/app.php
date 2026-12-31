<?php

use App\Http\Middleware\EnsureAccountIsActive;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetCurrentBusiness;
use App\Http\Middleware\VerifyFormBusiness;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);
        // Menu déplié ou replié : simple préférence d'affichage, écrite par app.js.
        $middleware->encryptCookies(except: ['menu']);
        $middleware->alias(['account.active' => EnsureAccountIsActive::class]);
        $middleware->group('business', [SetCurrentBusiness::class, VerifyFormBusiness::class]);

        // L'entreprise active doit être connue avant la liaison des modèles des
        // routes, qui passe par le scope de l'entreprise.
        $middleware->prependToPriorityList(SubstituteBindings::class, EnsureAccountIsActive::class);
        $middleware->prependToPriorityList(SubstituteBindings::class, SetCurrentBusiness::class);
        $middleware->prependToPriorityList(SubstituteBindings::class, VerifyFormBusiness::class);

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['password', 'password_confirmation', 'current_password', 'token']);
    })->create();
