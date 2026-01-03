<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SituacaoResource extends JsonResource
{
    /**
     * Transforma o recurso numa matriz.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id_situacao,
            'nome' => $this->nm_situacao,
        ];
    }
}
