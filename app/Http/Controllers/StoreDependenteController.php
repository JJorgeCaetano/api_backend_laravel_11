<?php


// app/Http/Controllers/StoreDependenteController.php
namespace App\Http\Controllers;

use App\Models\Dependente;
use App\Http\Requests\StoreDependenteRequest;
use App\Http\Resources\DependenteResource;
use Illuminate\Http\Response;

class StoreDependenteController extends Controller
{
    public function __invoke(StoreDependenteRequest $request)
    {
        $dependente = Dependente::create($request->validated());

        return (new DependenteResource($dependente->load('titular')))
                ->response()
                ->setStatusCode(Response::HTTP_CREATED);
    }
}
