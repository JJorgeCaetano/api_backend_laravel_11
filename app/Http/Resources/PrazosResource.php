<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class PrazosResource extends JsonResource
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
            'id_servico' => $this->id_servico,
            'id_pedido' => $this->id_pedido,
            'dt_abertura' => $this->dt_abertura,
            'nm_empresa' => $this->nm_empresa,
            'nm_lst_servico' => $this->nm_lst_servico,
            'nm_status' => $this->nm_status,
            'nm_autalizacao' => $this->nm_autalizacao,
            'nm_categoria' => $this->nm_categoria,
            'id_titular' => $this->id_titular,
            'nm_titular' => $this->nm_titular,
            'dt_nascimento' => $this->dt_nascimento,
            'id_consulado' => $this->id_consulado,
            'nm_consulado' => $this->nm_consulado,
            'nm_rnm' => $this->nm_rnm,
            'dt_validade' => $this->dt_validade,
            'id_empresa' => $this->id_empresa,
        ];
    }
}