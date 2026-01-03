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
            'dt_nascimento' => $this->dt_nascimento,
            'nm_rnm' => $this->nm_rnm,
            'id_consulado' => $this->id_consulado,
            'dt_validade' => $this->dt_validade,
            'nm_consulado' => $this->whenLoaded('consulado', fn() => $this->consulado->nm_consulado),
            'updated_at' => $this->updated_at,
            
           
        ];
    


    }
}
