<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setor;
use Illuminate\Http\Request;

class SetorController extends Controller
{
    /**
     * Retorna uma lista de todos os setores.
     * Rota: GET /api/setores
     */
    public function index()
    {
        // Simplesmente retorne a coleção. O Laravel cuidará da conversão para JSON.
       return Setor::where('nm_setor', '!=', 'Nenhum')
                    ->orderBy('nm_setor')
                    ->get();
    }

    /**
     * Retorna os detalhes de um setor específico, incluindo seus serviços.
     * Rota: GET /api/setores/{setor}
     */
    public function show(Setor $setor)
    {
        // Carrega o setor e seus serviços e retorna.
        return $setor->load('servicos');
    }
}