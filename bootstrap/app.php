<?php

use App\Http\Middleware\RestrictPublicDemo;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [RestrictPublicDemo::class]);
        $middleware->api(prepend: [RestrictPublicDemo::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->respond(function (Response $response): Response {
            if (request()->is('api/*') && $response->getStatusCode() >= 400 && $response->getStatusCode() !== 422) {
                $status = $response->getStatusCode();
                $response->headers->set('Content-Type', 'application/json');
                $response->setContent(json_encode(['message' => Response::$statusTexts[$status] ?? 'Request failed']));
            }

            return $response;
        });
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
