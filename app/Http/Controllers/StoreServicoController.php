<?php

// app/Http/Controllers/StoreServicoController.php
namespace App\Http\Controllers;

use App\Http\Requests\StoreServicoRequest;
use App\Http\Resources\ServicoResource;
use App\Models\Servico;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class StoreServicoController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(StoreServicoRequest $request)
    {
        $servico = Servico::create($request->validated());

        return (new ServicoResource($servico->load('setor')))
                ->response()
                ->setStatusCode(Response::HTTP_CREATED);
    }
}