<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateServicoRequest;
use App\Http\Resources\ServicoResource;
use App\Models\Servico;


class UpdateServicoController extends Controller
{
    public function __invoke(UpdateServicoRequest $request, Servico $servico)
    {
        // O UpdateServicoRequest já validou os dados
        $servico->update($request->validated());

        // Retorna o recurso atualizado, carregando a relação para garantir
        return new ServicoResource($servico->load('setor'));
    }
}