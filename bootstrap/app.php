<?php

use App\Http\Middleware\JwtMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse; // Already imported
use Illuminate\Database\UniqueConstraintViolationException; // Already imported
use Fruitcake\Cors\HandleCors; // <<-- Adicione esta linha

//use Throwable; // Already imported
use Illuminate\Http\Request; // <-- ADD THIS LINE

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
    web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    
    
    ->withMiddleware(function (Middleware $middleware) {
        //

        
        $middleware->alias([
            'jwt' => JwtMiddleware::class
        ]);
    })

    
    ->withExceptions(function (Exceptions $exceptions) {

        $exceptions->render(function (Throwable $e, Request $request) { // 'Request' will now be recognized
            if ($e instanceof UniqueConstraintViolationException) {
                if ($request->wantsJson() || $request->is('api/*')) {
                    return new JsonResponse([
                        'message' => 'Um registro com este dado único já existe.',
                        'errors' => [
                            'unique_field' => ['Um valor que precisa ser único já foi utilizado. Por favor, verifique seus dados.'],
                        ],
                    ], 409);
                }
            }
            return false;
        });
        
    })->create();