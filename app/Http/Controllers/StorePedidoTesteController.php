<?php

namespace App\Http\Controllers;

use App\Models\PedidoTeste;
use App\Http\Requests\StorePedidoTesteRequest;
use App\Http\Resources\PedidoTesteResource;
use Illuminate\Http\Response;

class StorePedidoTesteController extends Controller
{
    /**
     * Lida com o pedido de criação de um novo Pedido.
     */
    public function __invoke(StorePedidoTesteRequest $request)
    {
        // Pega apenas os dados que passaram na validação.
        $dadosValidados = $request->validated();

        // Adiciona os valores que são definidos pelo sistema.
        $dadosDoSistema = [
            'id_situacao' => 1, // Valor padrão
            'id_usuario'  => 39, // Valor padrão para o utilizador
        ];

        // Junta os dados validados do formulário com os dados do sistema.
        $dadosParaSalvar = array_merge($dadosValidados, $dadosDoSistema);

        $pedido = PedidoTeste::create($dadosParaSalvar);

        // Retorna o novo recurso criado com o status 201 (Created).
        return (new PedidoTesteResource($pedido))
                ->response()
                ->setStatusCode(Response::HTTP_CREATED);
    }
}
