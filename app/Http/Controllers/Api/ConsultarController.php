<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TitularResource;
use App\Http\Resources\EmpresaResource;
use App\Http\Requests\StoreTitularRequest;
use Illuminate\Http\JsonResponse;
use App\Models\Titular;
use App\Models\csl_tb_titulares;
use App\Models\Empresa;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;

class ConsultarController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    
    


 public function store(StoreTitularRequest $request): JsonResponse
    {
        $validatedData = $request->validated();

        // Garante que o nome seja salvo em maiúsculas
        $validatedData['nm_titular'] = mb_strtoupper($validatedData['nm_titular'], 'UTF-8');

        $titular = Titular::create($validatedData);

        // Carrega o relacionamento com a empresa para retornar o objeto completo
        $titular->load('empresa');

        return response()->json([
            'message' => 'Titular criado com sucesso!',
            'data' => $titular // Retorna o modelo diretamente
        ], 201); // 201 Created
    }

public function show($id)
    {
        // Procura o titular pelo ID ou falha (retornando um erro 404)
        $titular = Titular::findOrFail($id);

        // Retorna o titular encontrado
        return response()->json($titular, 200);
    }

    public function showEmpresaTitulares(Empresa $empresa): JsonResponse
    {
        // 1. O Laravel já encontrou a empresa pelo ID na URL (Route Model Binding).
        //    Se não encontrar, ele automaticamente retorna um erro 404.

        // 2. Usamos `load()` para carregar a relação 'titulares' de forma eficiente.
        //    Isso garante que todos os titulares sejam buscados em uma única query.
        $empresa->load('titulares');

        // 3. Retornamos o EmpresaResource. Como a relação 'titulares' foi carregada,
        //    o `whenLoaded('titulares')` dentro do resource irá funcionar e incluir a lista.
        return (new EmpresaResource($empresa))->response();
    }

    public function update(Request $request, $id)
    {
        // Procura o titular pelo ID ou falha (retornando um erro 404)
        $titular = Titular::findOrFail($id);

        // Define as regras de validação. 'sometimes' significa que a validação
        // só será aplicada se o campo estiver presente na requisição.
        // Isso é útil para requisições PATCH.
        $validator = Validator::make($request->all(), [
            'nm_empresa' => 'sometimes|required|string|max:255',
            'name' => 'sometimes|required|string|max:255',
        ]);

        // Se a validação falhar, retorna os erros
        if ($validator->fails()) {
            return response()->json($validator->errors(), 400);
        }

        // Atualiza o titular com os dados validados da requisição
        $titular->update($request->all());

        // Retorna o titular atualizado com o status 200 (OK)
        return response()->json($titular, 200);
    }

 //public function update(UpdateTitularRequest $request, Titular $titular)
    //{
        // 2. A validação já foi executada automaticamente pelo UpdateTitularRequest.
        //    O método validated() retorna apenas os dados que passaram na validação.
    //    $titular->update($request->validated());

        // 3. Retorna o titular atualizado.
        //    (Opcional: pode usar um TitularResource aqui para consistência)
     //   return response()->json($titular);
   // }





    public function destroy($id)
    {
        // Procura o titular pelo ID ou falha (retornando um erro 404)
        $titular = Titular::findOrFail($id);

        // Deleta o registro do banco de dados
        $titular->delete();

        // Retorna uma resposta vazia com o status 204 (No Content) para indicar sucesso
        return response()->json(null, 204);
    }

        

}
