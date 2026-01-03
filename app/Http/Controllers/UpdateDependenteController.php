<?php

namespace App\Http\Controllers;

use App\Models\Dependente;
use App\Http\Requests\UpdateDependenteRequest;
use App\Http\Resources\DependenteResource;

class UpdateDependenteController extends Controller
{
    public function __invoke(UpdateDependenteRequest $request, Dependente $dependente)
    {
        $dependente->update($request->validated());
        return new DependenteResource($dependente->load('titular'));
    }
}
