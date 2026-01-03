<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Titular;
use App\Http\Requests\UpdateTitularRequest;
use App\Http\Resources\TitularResource;

class UpdateTitularController extends Controller
{
    
    public function __invoke(UpdateTitularRequest $request, Titular $titular)
    {
        $titular->update($request->validated());

        return new TitularResource($titular->load('empresa'));
    }
}

