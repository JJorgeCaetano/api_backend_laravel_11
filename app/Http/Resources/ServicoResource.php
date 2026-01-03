<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ServicoResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id_lst_servico' => $this->id_lst_servico,
            'nm_lst_servico' => $this->nm_lst_servico,
            'id_setor' => $this->id_setor,
            'id_empresa' => $this->id_empresa, // Incluindo o id_empresa, se existir

            // ✅ CORREÇÃO: Garante que o objeto 'setor' completo seja incluído
            // quando a relação for carregada pelo controller (com ->with('setor')).
            // O seu frontend poderá então aceder a 'item.setor.nm_setor'.
            'setor' => $this->whenLoaded('setor'),
            
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
