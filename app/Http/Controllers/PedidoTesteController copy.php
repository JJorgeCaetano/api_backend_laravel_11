<?php

namespace App\Http\Controllers;

use App\Models\PedidoTeste;
use App\Http\Requests\StorePedidoTesteRequest;
use App\Http\Requests\UpdatePedidoTesteRequest;
use App\Http\Resources\PedidoTesteResource;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;

class PedidoTesteController extends Controller
{
    /**
     * Lista os pedidos com busca, ordenação e paginação.
     */
   public function index(Request $request)
    {
        $search = $request->query('search');
        $sortBy = $request->query('sortBy', 'id_pedido');
        $sortType = $request->query('sortType', 'desc');
        $rowsPerPage = $request->query('rowsPerPage', 10);

        $query = PedidoTeste::with(['empresa', 'usuario', 'situacao', 'mrsContato', 'divisao', 'parceiro', 'grupo'])
                            ->orderBy($sortBy, $sortType);

        $query->when($search, function ($q) use ($search) {
            return $q->where(function ($subQuery) use ($search) {
                $subQuery->where('id_pedido', 'like', "%{$search}%")
                         ->orWhere('nm_cont_emp', 'like', "%{$search}%")
                         // ✅ CORREÇÃO: Usando 'orWhere' para colunas da tabela principal
                         ->orWhere('num_fiscal', 'like', "%{$search}%")
                         ->orWhere('dt_faturada', 'like', "%{$search}%")
                         // Os 'orWhereHas' para relacionamentos permanecem os mesmos
                         ->orWhereHas('grupo', fn($q) => $q->where('nm_grp_particular', 'like', "%{$search}%"))
                         ->orWhereHas('divisao', fn($q) => $q->where('nm_divisao', 'like', "%{$search}%"))
                         ->orWhereHas('mrsContato', fn($q) => $q->where('nm_mrs_contato', 'like', "%{$search}%"))
                         ->orWhereHas('situacao', fn($q) => $q->where('nm_situacao', 'like', "%{$search}%"))
                         ->orWhereHas('empresa', fn($q) => $q->where('nm_empresa', 'like', "%{$search}%"))
                         ->orWhereHas('parceiro', fn($q) => $q->where('nm_parceiro', 'like', "%{$search}%"));
            });
        });

        $pedidos = $query->paginate($rowsPerPage);
        
        return PedidoTesteResource::collection($pedidos);
    }

 /**
     * Retorna a lista de pedidos filtrada por ID_EMPRESA do usuário autenticado.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Resources\Json\AnonymousResourceCollection|\Illuminate\Http\JsonResponse
     */
    
 public function indexEmpresa(Request $request)
    {
        // Obtém o usuário autenticado
        $user = Auth::user();

        // Se não houver usuário logado, retorna um erro de não autorizado
        if (!$user || !isset($user->id_empresa)) {
            return response()->json(['message' => 'Usuário não autorizado ou sem ID de empresa.'], 403);
        }

        $search = $request->query('search');
        $sortBy = $request->query('sortBy', 'id_pedido');
        $sortType = $request->query('sortType', 'desc');
        $rowsPerPage = $request->query('rowsPerPage', 10);

        // ✅ Filtra a consulta por ID_EMPRESA do usuário
        $query = PedidoTeste::with(['empresa', 'usuario', 'situacao', 'mrsContato', 'divisao', 'parceiro', 'grupo'])
                            ->where('id_empresa', $user->id_empresa)
                            ->orderBy($sortBy, $sortType);

        // Aplica o filtro de busca se um termo for enviado
        $query->when($search, function ($q) use ($search) {
            $q->where(function ($subQuery) use ($search) {
                $subQuery->where('id_pedido', 'like', "%{$search}%")
                         ->orWhere('nm_cont_emp', 'like', "%{$search}%")
                         ->orWhereHas('grupo', fn($q) => $q->where('nm_grp_particular', 'like', "%{$search}%"))
                         ->orWhereHas('divisao', fn($q) => $q->where('nm_divisao', 'like', "%{$search}%"))
                         ->orWhereHas('mrsContato', fn($q) => $q->where('nm_mrs_contato', 'like', "%{$search}%"))
                         ->orWhereHas('situacao', fn($q) => $q->where('nm_situacao', 'like', "%{$search}%"))
                         ->orWhereHas('empresa', fn($q) => $q->where('nm_empresa', 'like', "%{$search}%"))
                         ->orWhereHas('parceiro', fn($q) => $q->where('nm_parceiro', 'like', "%{$search}%"));
            });
        });

        $pedidos = $query->paginate($rowsPerPage);
        
        return PedidoTesteResource::collection($pedidos);
    }

    
    /**
     * Cria um novo pedido e todos os seus relacionamentos em uma única transação.
     */
    public function store(StorePedidoTesteRequest $request)
    {
        $validatedData = $request->validated();

        try {
            DB::beginTransaction();

            $pedido = PedidoTeste::create($validatedData);

          //  if (!empty($validatedData['titulares'])) {
           //     $pedido->titulares()->attach($validatedData['titulares']);
           // }

           // ✅ Lógica adaptada para aceitar gynNumber como null
            if (!empty($validatedData['titulares'])) {
                $titularesData = collect($validatedData['titulares'])->mapWithKeys(function ($item) use ($pedido) {
                    return [
                        $item['id_titular'] => [
                            'id_empresa' => $pedido->id_empresa, 
                            'gynNumber' => $item['gynNumber'] ?? null, // Será NULL se não estiver no Request
                        ]
                    ];
                });
                $pedido->titulares()->attach($titularesData);
            }

            if (!empty($validatedData['dependentes'])) {
                $dependentesData = collect($validatedData['dependentes'])->mapWithKeys(fn($item) => [$item['id_dependente'] => ['id_titular' => $item['id_titular']]]);
                $pedido->dependentes()->attach($dependentesData);
            }

            if (!empty($validatedData['detalhesServicos'])) {
                $pedido->pedidoServicos()->createMany($validatedData['detalhesServicos']);
            }

            if (!empty($validatedData['detalhesDespesas'])) {
                $pedido->pedidoDespesas()->createMany($validatedData['detalhesDespesas']);
            }

            DB::commit();

            return (new PedidoTesteResource($pedido))->response()->setStatusCode(201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Erro ao salvar o pedido.', 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Atualiza um pedido e todos os seus relacionamentos em uma única transação.
     */
    public function update(UpdatePedidoTesteRequest $request, PedidoTeste $pedidoTeste)
    {
        $validatedData = $request->validated();

        try {
            DB::beginTransaction();

            $pedidoTeste->update($validatedData);

            // ✅ Lógica adaptada para aceitar gynNumber como null
            $titularesData = collect($validatedData['titulares'] ?? [])->mapWithKeys(function ($item) use ($pedidoTeste) {
                return [
                    $item['id_titular'] => [
                        'id_empresa' => $pedidoTeste->id_empresa, 
                        'gynNumber' => $item['gynNumber'] ?? null, // Será NULL se não estiver no Request
                    ]
                ];
            });

            $pedidoTeste->titulares()->sync($validatedData['titulares'] ?? []);
            
            $dependentesData = collect($validatedData['dependentes'] ?? [])->mapWithKeys(fn($item) => [$item['id_dependente'] => ['id_titular' => $item['id_titular']]]);
            $pedidoTeste->dependentes()->sync($dependentesData);

            $pedidoTeste->pedidoServicos()->delete();
            if (!empty($validatedData['detalhesServicos'])) {
                $pedidoTeste->pedidoServicos()->createMany($validatedData['detalhesServicos']);
            }

            $pedidoTeste->pedidoDespesas()->delete();
            if (!empty($validatedData['detalhesDespesas'])) {
                $pedidoTeste->pedidoDespesas()->createMany($validatedData['detalhesDespesas']);
            }

            DB::commit();

            return new PedidoTesteResource($pedidoTeste);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'Erro ao atualizar o pedido.', 'error' => $e->getMessage()], 500);
        }
    }
    
    public function show(PedidoTeste $pedidoTeste)
    {
        $pedidoTeste->load(['empresa', 'usuario', 'situacao', 'divisao', 'mrsContato', 'grupo', 'parceiro']);
        return new PedidoTesteResource($pedidoTeste);
    }

    public function destroy(PedidoTeste $pedidoTeste)
    {
        $pedidoTeste->delete();
        return response()->noContent();
    }

    /**
     * Gera um PDF para um pedido específico, escolhendo o template com base no setor.
     */
    public function exportPDF(PedidoTeste $pedidoTeste)
    {
        $pedidoTeste->load([
            'empresa', 
            'empresa.tipoMrs',
            'empresa.tipoEmpresa',
            'usuario', 'situacao', 'divisao', 'mrsContato', 'grupo', 'parceiro',
            'titulares',
            'dependentes',
            'pedidoServicos.servico.setor',
            'pedidoServicos.estado',
            'pedidoServicos.consulado',
            'pedidoDespesas.despesa'

        ]);

        $primeiroServico = $pedidoTeste->pedidoServicos->first();
        $nomeSetor = '';

        if ($primeiroServico && $primeiroServico->servico && $primeiroServico->servico->setor) {
            $nomeSetor = strtoupper($primeiroServico->servico->setor->nm_setor);
        }
        
        $viewName = 'pdfs.pedido'; // Padrão

        switch ($nomeSetor) {
            case 'RELOCATION':
                $viewName = 'pdfs.pedidoRelocation';
                break;
            case 'EMIGRAÇÃO':
                $viewName = 'pdfs.pedidoEmigracao';
                break;
        }

        $pdf = Pdf::loadView($viewName, ['pedido' => $pedidoTeste])->setPaper('a4', 'portrait');
        return $pdf->stream('pedido-'.$pedidoTeste->id_pedido.'.pdf');
    }
}
