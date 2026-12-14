<?php

use App\Exceptions\YasminaException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
      $exceptions->shouldRenderJsonWhen(fn ($request) => $request->is('api/*') || $request->expectsJson());
        $exceptions->render(function (YasminaException $e) {
            return response()->json(['message' => $e->getMessage()], 503);
        });

        // Yasmina answered with an error we did not expect (4xx): never show its raw text.
        $exceptions->render(function (RequestException $e, $request) {
            if ($request->is('api/*')) {
                return response()->json(['message' => 'Yasmina returned an unexpected error. Please try again.'], 502);
            }
        });

        // Any other crash in the API: details go to storage/logs/laravel.log, the user sees our normal message.
        $exceptions->render(function (Throwable $e, $request) {
            if (! $request->is('api/*')
                || $e instanceof HttpExceptionInterface
                || $e instanceof ValidationException
                || $e instanceof AuthenticationException) {
                return null;
            }

            return response()->json(['message' => 'Something went wrong on our side. Please try again.'], 500);
        });
    })->create();
