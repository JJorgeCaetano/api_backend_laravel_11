<?php

namespace App\Http\Resources;


use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MrsContatoResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id_mrs_contato,
            'nome' => $this->nm_mrs_contato,
            'ativo' => $this->mrs_contato_ativo,
            'dataCadastro' => $this->cad_mrs_contato->format('d/m/Y H:i:s'),
        ];
    }
}
