<?php

namespace App\Http\Controllers;

use App\Repositories\AmparoRepository;
use App\Http\Requests\AmparoRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AmparoController extends Controller
{
    public function __construct(
        private AmparoRepository $amparoRepository
    ) {}

    /**
     * GET /api/amparos
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $filters = $request->all();
            $amparos = $this->amparoRepository->getAmparosComFiltros($filters);

            return response()->json([
                'data' => $amparos->items(),
                'meta' => [
                    'total' => $amparos->total(),
                    'current_page' => $amparos->currentPage(),
                    'per_page' => $amparos->perPage(),
                    'last_page' => $amparos->lastPage(),
                ]
            ]);

        } catch (\Throwable $e) {
            \Log::error('Erro ao buscar amparos: ' . $e->getMessage());
            return response()->json([
                'message' => 'Erro interno ao buscar amparos',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * GET /api/amparos/ativos
     */
    public function ativos(): JsonResponse
    {
        try {
            $amparos = $this->amparoRepository->getAmparosAtivos();

            return response()->json([
                'data' => $amparos,
                'total' => $amparos->count()
            ]);

        } catch (\Throwable $e) {
            \Log::error('Erro ao buscar amparos ativos: ' . $e->getMessage());
            return response()->json([
                'message' => 'Erro interno ao buscar amparos ativos'
            ], 500);
        }
    }

    /**
     * GET /api/amparos/{id}
     */
    public function show(int $id): JsonResponse
    {
        try {
            $amparo = $this->amparoRepository->findAmparoAtivo($id);

            if (!$amparo) {
                return response()->json([
                    'message' => 'Amparo não encontrado ou inativo'
                ], 404);
            }

            return response()->json([
                'data' => $amparo->load('categoria')
            ]);

        } catch (\Throwable $e) {
            \Log::error("Erro ao buscar amparo {$id}: " . $e->getMessage());
            return response()->json([
                'message' => 'Erro interno ao buscar amparo'
            ], 500);
        }
    }

    /**
     * POST /api/amparos
     */
    public function store(AmparoRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();
            $amparo = $this->amparoRepository->criarAmparo($data);

            return response()->json([
                'message' => 'Amparo criado com sucesso',
                'data' => $amparo->load('categoria')
            ], 201);

        } catch (\Throwable $e) {
            \Log::error('Erro ao criar amparo: ' . $e->getMessage());
            return response()->json([
                'message' => 'Erro interno ao criar amparo',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * PUT /api/amparos/{id}
     */
    public function update(AmparoRequest $request, int $id): JsonResponse
    {
        try {
            $data = $request->validated();
            $updated = $this->amparoRepository->atualizarAmparo($id, $data);

            if (!$updated) {
                return response()->json([
                    'message' => 'Amparo não encontrado'
                ], 404);
            }

            $amparo = $this->amparoRepository->findAmparoAtivo($id);

            return response()->json([
                'message' => 'Amparo atualizado com sucesso',
                'data' => $amparo->load('categoria')
            ]);

        } catch (\Throwable $e) {
            \Log::error("Erro ao atualizar amparo {$id}: " . $e->getMessage());
            return response()->json([
                'message' => 'Erro interno ao atualizar amparo'
            ], 500);
        }
    }

    /**
     * GET /api/amparos/estatisticas
     */
    public function estatisticas(): JsonResponse
    {
        try {
            $estatisticas = $this->amparoRepository->getEstatisticas();

            return response()->json([
                'data' => $estatisticas
            ]);

        } catch (\Throwable $e) {
            \Log::error('Erro ao buscar estatísticas: ' . $e->getMessage());
            return response()->json([
                'message' => 'Erro interno ao buscar estatísticas'
            ], 500);
        }
    }
}