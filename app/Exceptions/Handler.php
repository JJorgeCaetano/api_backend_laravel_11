<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Throwable;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Illuminate\Auth\AuthenticationException; // Para o erro 401 de autenticação

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });

        // Este método é crucial para interceptar exceções e retornar JSON
        $this->renderable(function (Throwable $e, $request) {
            // Se a requisição espera JSON (baseado no cabeçalho Accept)
            if ($request->wantsJson()) {

                if ($e instanceof NotFoundHttpException) {
                    return response()->json([
                        'message' => 'Recurso não encontrado. A URL solicitada não existe.',
                        'error_code' => 'NOT_FOUND'
                    ], 404);
                }

                if ($e instanceof MethodNotAllowedHttpException) {
                    return response()->json([
                        'message' => 'Método HTTP não permitido para esta rota.',
                        'error_code' => 'METHOD_NOT_ALLOWED'
                    ], 405);
                }

                if ($e instanceof AuthenticationException) {
                    // Sobrescreve o comportamento padrão de AuthenticationException
                    return response()->json([
                        'message' => 'Não autenticado. Por favor, forneça um token válido.',
                        'error_code' => 'UNAUTHENTICATED'
                    ], 401);
                }

                // Para outras exceções não especificadas acima, retorne um erro genérico
                // (útil para erros 500 internos sem expor detalhes sensíveis em produção)
                if (config('app.debug')) {
                    // Em ambiente de desenvolvimento, mostre mais detalhes
                    return response()->json([
                        'message' => $e->getMessage(),
                        'exception_type' => class_basename($e),
                        'file' => $e->getFile(),
                        'line' => $e->getLine()
                    ], 500);
                } else {
                    // Em produção, uma mensagem genérica de erro no servidor
                    return response()->json([
                        'message' => 'Ocorreu um erro interno no servidor.',
                        'error_code' => 'INTERNAL_SERVER_ERROR'
                    ], 500);
                }
            }
        });
    }
}