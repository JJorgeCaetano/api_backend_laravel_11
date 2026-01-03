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

class DependenteController extends Controller


{

   public function index(Request $request)
    {
        $perPage = $request->input('per_page', 10);
        $search = $request->input('search');

        // ✅ 2. Use o model da View para iniciar a query
        $query = VwDependente::query();

        // 3. Aplica o filtro de busca diretamente nas colunas da View
        $query->when($search, function ($q) use ($search) {
            return $q->where(function ($subQuery) use ($search) {
                // Procura no nome do dependente OU no nome do titular
                $subQuery->where('name', 'like', "%{$search}%")
                         ->orWhere('nm_titular', 'like', "%{$search}%");
            });
        });

        // 4. Ordena e pagina o resultado. O Eloquent faz toda a mágica.
        $resultadoPaginado = $query->orderBy('id', 'desc')->paginate($perPage);

        // A resposta já vem com a estrutura correta para o frontend
        return $resultadoPaginado;
    }

  
 public function store(Request $request)
    {
        // Validação dos dados recebidos.
        $validatedData = $request->validate(
            [
                 'name' => 'required|string|max:255',
                // CORREÇÃO: Adicionado ':' depois de 'exists'
               
                'titular_id' => 'required|exists:tb_titulares,id', 
            ],
            [
               'name.required' => 'o nome do Titular é necessário!',
               'titular_id.required' => 'É necessário selecionar um Titular!',
               'titular_id.exists' => 'O Titular selecionado não é válido!',
                
            ]
        );

        // Usar diretamente o array $validatedData garante que todos os campos
        // validados, incluindo 'empresa_id', sejam passados para o método create.
        $titular = Dependente::create($validatedData);

        return response()->json($titular, 201);
    }

    
public function show($id)
    {
        // Procura o dependente pelo ID ou falha (retornando um erro 404)
        $registro = Dependente::findOrFail($id);

        // Retorna o dependente encontrado
        return response()->json($registro, 200);
    }

///EXCLUIR DEPOIS////
public function updateXXX(Request $request, $id)
    {
        // Procura o titular pelo ID ou falha (retornando um erro 404)
        $titular = Dependente::findOrFail($id);

        // Define as regras de validação. 'sometimes' significa que a validação
        // só será aplicada se o campo estiver presente na requisição.
        // Isso é útil para requisições PATCH.
        $validator = Validator::make($request->all(), [
            'nm_empresa' => 'sometimes|required|string|max:255',
            'nm_titular' => 'sometimes|required|string|max:255',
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


    public function update(Request $request, Dependente $dependente)
    {
        // 1. Validação dos dados recebidos do frontend 🛡️
        $validatedData = $request->validate([
            'name' => 'sometimes|required|string|max:255',
               'titular_id' => [
                'sometimes',
                'required',
                'integer',
                // Garante que o titular_id existe na tabela de titulares
                'exists:tb_titulares,id', 
                // Garante que este titular pertence à empresa informada
               // Rule::exists('tb_titulares', 'id')->where('empresa_id', $dependente->empresa_id),
            ],
        ]);

        // 2. Atualiza o dependente com os dados validados ⚙️
        $dependente->update($validatedData);

        // 3. Retorna o dependente atualizado como resposta JSON ✅
        return response()->json($dependente);
    }

    // ... outros métodos do seu controller (index, store, destroy, etc.)


    public function destroy($id)
    {
        // Procura o titular pelo ID ou falha (retornando um erro 404)
        $registro = Dependente::findOrFail($id);

        // Deleta o registro do banco de dados
        $registro->delete();

        // Retorna uma resposta vazia com o status 204 (No Content) para indicar sucesso
        return response()->json(null, 204);
    }

}
