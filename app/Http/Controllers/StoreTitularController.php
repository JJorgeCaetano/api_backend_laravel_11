<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Titular;
use App\Http\Requests\StoreTitularRequest;
use App\Http\Resources\TitularResource;
use Illuminate\Http\Response;

class StoreTitularController extends Controller
{
    /**
     * Lida com o pedido de criação de um novo Titular.
     *
     * @param  \App\Http\Requests\StoreTitularRequest  $request
     * @return \Illuminate\Http\Response
     */
    public function __invoke(StoreTitularRequest $request)
    {
        // A validação já foi executada automaticamente pelo StoreTitularRequest.
        // O método validated() retorna apenas os dados que passaram na validação.
        $titular = Titular::create($request->validated());

        // Retorna o novo recurso criado, carregando o relacionamento com a empresa,
        // e define o status HTTP para 201 (Created).
        return (new TitularResource($titular->load('empresa')))
                ->response()
                ->setStatusCode(Response::HTTP_CREATED);
    }
}
