<?php

namespace App\Http\Controllers;

use App\Models\TbServico;
use App\Models\csl_lista_servicos; // 1. Importa o modelo de consulta
use Illuminate\Http\JsonResponse;
use App\Http\Resources\ServicoResource;
use App\Http\Requests\StoreServicoRequest;
use App\Http\Requests\UpdateServicoRequest;
use App\Models\Servico;
use App\Models\tb_lista_servicos;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TbServicosController extends Controller
{
    /**
     * Retorna uma lista de todos os serviços usando o modelo de consulta.
     */
  //  public function index(): AnonymousResourceCollection
 //   {
   //     // 2. Usa o modelo csl_lista_servicos para a listagem
   //     $servicos = tb_lista_servicos::orderBy('id_lst_servico', 'desc')->get();
   //     return ServicoResource::collection($servicos);
  //  }


  
    /**
     * Salva um novo serviço no banco de dados.
     */
    public function store(StoreServicoRequest $request): JsonResponse
    {
        // A criação ainda usa o modelo principal TbServico
        $servico = Servico::create($request->validated());

        // Carrega o registro correspondente do modelo de consulta para a resposta
        $servicoParaResposta = csl_lista_servicos::find($servico->id_lst_servico);

        return (new ServicoResource($servicoParaResposta))
                ->additional(['message' => 'Serviço criado com sucesso!'])
                ->response()
                ->setStatusCode(201);
    }

    /**
     * Retorna os dados de um serviço específico usando o modelo de consulta.
     */
    public function show(csl_lista_servicos $servico): ServicoResource
    {
        // 3. Usa o Route Model Binding com o modelo de consulta
        // O Laravel encontra o registro automaticamente.
        return new ServicoResource($servico);
    }

    /**
     * Atualiza os dados de um serviço existente.
     */
    public function update(UpdateServicoRequest $request, Servico $servico): JsonResponse
    {
        // A atualização usa o modelo principal TbServico
        $servico->update($request->validated());
        
        // Carrega o registro correspondente do modelo de consulta para a resposta
        $servicoParaResposta = csl_lista_servicos::find($servico->id_lst_servico);

        return (new ServicoResource($servicoParaResposta))
                ->additional(['message' => 'Serviço atualizado com sucesso!'])
                ->response();
    }

    /**
     * Remove um serviço do banco de dados.
     */
    public function destroy(Servico $servico): JsonResponse
    {
        // A deleção usa o modelo principal TbServico
        $servico->delete();
        return response()->json(null, 204);
    }
}
