<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Despesa;
use App\Rules\NotGibberish;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class DespesaController extends Controller
{
    /**
     * Exibe uma lista de todas as despesas.
     */
  public function index()
    {
        // Retorna todos os registos ordenados.
        return response()->json(Despesa::orderBy('id_lst_despesa', 'desc')->get());
    }
    /**
     * Cria uma nova despesa.
     */
    public function store(Request $request)
    {
        // ✅ CORREÇÃO: Limpa os espaços em branco do input antes da validação.
        $request->merge(['nm_lst_despesa' => trim($request->input('nm_lst_despesa'))]);

        $dadosValidados = $request->validate([
            'nm_lst_despesa' => [
                'required',
                'string',
                'max:255',
                'unique:tb_lista_despesas,nm_lst_despesa',
                new NotGibberish(), // ✅ REGRA ATIVADA
            ],
            'status' => 'sometimes|boolean',
        ]);

        $despesa = Despesa::create($dadosValidados);

        return response()->json($despesa, Response::HTTP_CREATED);
    }

    /**
     * Atualiza uma despesa existente.
     */
    public function update(Request $request, Despesa $despesa)
    {
        // ✅ CORREÇÃO: Limpa os espaços em branco também na atualização.
        if ($request->has('nm_lst_despesa')) {
            $request->merge(['nm_lst_despesa' => trim($request->input('nm_lst_despesa'))]);
        }

        $dadosValidados = $request->validate([
            'nm_lst_despesa' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('tb_lista_despesas', 'nm_lst_despesa')->ignore($despesa->id_lst_despesa, 'id_lst_despesa'),
                new NotGibberish(), // ✅ REGRA ATIVADA
            ],
            'status' => 'sometimes|boolean',
        ]);

        $despesa->update($dadosValidados);

        return response()->json($despesa);
    }

    /**
     * Exclui uma despesa (Soft Delete).
     */
    public function destroy(Despesa $despesa)
    {
        $despesa->delete();

        return response()->noContent();
    }
}
