<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GrupoResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // Este resource assume que o seu modelo 'Grupo' tem as colunas 'id_grp_part' e 'nm_grp_particular'.
        // Adapte os nomes se forem diferentes.
        return [
            'id_grp_part' => $this->id_grp_part,
            'nm_grp_particular' => $this->nm_grp_particular,
            // Adicione outros campos do seu modelo 'Grupo' que queira expor na API.
        ];
    }
}