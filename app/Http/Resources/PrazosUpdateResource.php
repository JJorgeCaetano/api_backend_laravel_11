<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class PrazosUpdateResource extends JsonResource
{
    /**
     * Transforma o recurso em um array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
   public function toArray($request)
    {
        return [
            'id_titular' => $this->id_titular,
            'nm_titular' => $this->nm_titular,
            'passaport' => $this->passaport,
            
           
            'dt_nascimento' => $this->dt_nascimento, 
            'nm_rnm' => $this->nm_rnm, 
            'dt_validade' => $this->dt_validade, 
            'id_empresa' => $this->id_empresa,
            'nm_empresa' => $this->whenLoaded('empresa', fn() => $this->empresa->nm_empresa),
            'id_nacionalidade' => $this->id_nacionalidade,
            'id_consulado' => $this->id_consulado,
            'nm_consulado' => $this->whenLoaded('consulado', fn() => $this->consulado->nm_consulado),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
    
}
