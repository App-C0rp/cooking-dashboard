<?php

use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->append(SetLocale::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (ValidationException $e, Request $request) {
            $messages = $e->validator->errors()->all();

            if (! count($messages) || ! is_string($messages[0])) {
                return response()->json(['message' => __('validation.invalid_data'), 'errors' => $e->errors()], $e->status);
            }

            $message = array_shift($messages);

            if ($count = count($messages)) {
                $message .= ' '.trans_choice('validation.more_errors', $count, compact('count'));
            }

            return response()->json([
                'message' => $message,
                'errors' => $e->errors(),
            ], $e->status);
        });
    })->create();
