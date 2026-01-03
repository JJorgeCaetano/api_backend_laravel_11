<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PedidoTitularResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_ped_titular' => $this->id_ped_titular,
            'id_pedido' => $this->id_pedido,
            'id_empresa' => $this->id_empresa,
            'id_titular' => $this->id_titular,
            'gynNumber' => $this->gynNumber,
            
            'pedido' => new PedidoTesteResource($this->whenLoaded('pedido')),
            'empresa' => new EmpresaResource($this->whenLoaded('empresa')),
            'titular' => new TitularResource($this->whenLoaded('titular')),
        ];
    }
}
