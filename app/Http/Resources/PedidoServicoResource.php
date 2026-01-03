<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PedidoServicoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_visto_servico' => $this->id_visto_servico,
            'id_pedido' => $this->id_pedido,
            'id_lst_servico' => $this->id_lst_servico,
            'id_individual' => $this->id_individual,
            'id_estado' => $this->id_estado,
            'id_consulado' => $this->id_consulado,
            'serv_quant' => $this->serv_quant,
            'preco_serv' => $this->preco_serv,
            
            // Inclui os dados das relações se elas forem carregadas
            'pedido' => new PedidoTesteResource($this->whenLoaded('pedido')),
            'servico' => new ServicoResource($this->whenLoaded('servico')),
        ];
    }
}
