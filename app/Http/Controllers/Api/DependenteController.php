<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\csl_tb_dependentes;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use App\Models\Dependente;
use App\Models\VwDependente;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Http\Response; 

use App\Http\Resources\DependenteResource; // Importe o novo Resource
use App\Rules\NotGibberish;

class DependenteController extends Controller



{

   
    /**
     * Exibe uma lista paginada e pesquisável de dependentes usando a View.
     */
 public function index(Request $request)
{
    $perPage  = $request->input('per_page', 10);
    $search   = $request->input('search');
    $sortBy   = $request->input('sortBy');
    $sortType = $request->input('sortType', 'asc');

    $query = VwDependente::query()
        ->select([
            'id_dependente',
            'nm_dependente',
            'id_empresa',
            'id_titular',
            'nm_titular',        // 🔹 garante que vai pro JSON
        ]);

    // Busca
    $query->when($search, function ($q) use ($search) {
        $q->where(function ($sub) use ($search) {
            $sub->where('nm_titular', 'like', "%{$search}%")
                ->orWhere('nm_dependente', 'like', "%{$search}%");
        });
    });

    // Ordenação
    $query->when($sortBy, function ($q) use ($sortBy, $sortType) {
        $q->orderBy($sortBy, $sortType);
    }, function ($q) {
        $q->orderBy('id_dependente', 'desc');
    });

    return $query->paginate($perPage);
}
    // ... Seus outros métodos (store, update, destroy, etc.)


    /**
     * Cria um novo dependente.
     */
   

    /**
     * Exibe um dependente específico.
     */
    // ✅ Usa Route-Model Binding para simplificar
    public function show(Dependente $dependente)
    {
        // Carrega o relacionamento e retorna através do Resource
        return new DependenteResource($dependente->load('titular'));
    }

    /**
     * Atualiza um dependente existente.
     */
    // ✅ Usa Route-Model Binding
  
    /**
     * Remove um dependente (Soft Delete).
     */
    public function destroy(Dependente $dependente)
    {
        $dependente->delete();

        return response()->noContent();
    }
}