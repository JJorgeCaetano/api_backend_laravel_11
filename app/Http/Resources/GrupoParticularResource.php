<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GrupoParticularResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id_grupo' => $this->id_grp_part,
            'nm_grp_particular' => $this->nm_grp_particular,
            // Adicione outras colunas da sua tabela 'tb_grupo_particular' que você queira expor na API.
            // Exemplo, se houver uma coluna de status:
            // 'status' => $this->status,
        ];
    }
}