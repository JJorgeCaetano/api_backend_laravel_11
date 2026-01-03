<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PedidoTesteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id_pedido' => $this->id_pedido,
            'nm_cont_emp' => $this->nm_cont_emp,
            'num_controle' => $this->num_controle,
            'num_fiscal' => $this->num_fiscal,
            'ped_obs' => $this->ped_obs,
            'dt_abertura' => $this->dt_abertura,
            'dt_situacao' => $this->dt_situacao,
            'dt_faturada' => $this->dt_faturada,
            
            // ✅ CORREÇÃO: Adicionados os IDs das chaves estrangeiras
            // para que o formulário do Vue possa preencher os selects.
            'id_empresa' => $this->id_empresa,
            'id_usuario' => $this->id_usuario,
            'id_situacao' => $this->id_situacao, // <-- Este campo estava em falta
            'id_divisao' => $this->id_divisao,
            'id_mrs_contato' => $this->id_mrs_contato,
            'id_grp_part' => $this->id_grp_part,
            'id_parceiro' => $this->id_parceiro,
            
            // As relações completas são mantidas para exibir nomes e outros detalhes.
            'empresa' => new EmpresaResource($this->whenLoaded('empresa')),
            'usuario' => new UsuarioResource($this->whenLoaded('usuario')),
            'situacao' => new SituacaoResource($this->whenLoaded('situacao')),
            'divisao' => new DivisaoResource($this->whenLoaded('divisao')),
            'mrs_contato' => new MrsContatoResource($this->whenLoaded('mrsContato')),
            'grupo' => new GrupoResource($this->whenLoaded('grupo')),
            'parceiro' => new ParceiroResource($this->whenLoaded('parceiro')),

             // ✅ LÓGICA ADICIONADA AQUI
            // Cria dinamicamente a URL para o PDF deste pedido específico.
            'url_do_pdf' => url('/api/pedidos-teste/' . $this->id_pedido . '/export-pdf')
        ];
    }
}
