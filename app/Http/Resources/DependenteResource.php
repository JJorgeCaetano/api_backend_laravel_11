<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DependenteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            
            'id_dependente' => $this->id_dependente,
            'nm_dependente' => $this->nm_dependente,
            'id_titular' => $this->id_titular,
          
            
            // Carrega os dados do titular se a relação estiver carregada
            'titular' => new TitularResource($this->whenLoaded('titular')),
        ];
    }
}
