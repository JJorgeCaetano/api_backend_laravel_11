<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PedidoResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id_pedido,
            'dataAbertura' => $this->dt_abertura->format('d/m/Y H:i:s'),
            'situacaoId' => $this->id_situacao,
            'contatoEmpresa' => $this->nm_cont_emp,
            'dataSituacao' => $this->dt_situacao,
            'divisaoId' => $this->id_divisao,
            'usuarioId' => $this->id_usuario,
            'mrsContatoId' => $this->id_mrs_contato,
            'empresaId' => $this->id_empresa,
            'grupoParticularId' => $this->id_grp_part,
            'numeroControle' => $this->num_controle,
            'observacoes' => $this->ped_obs,
            'parceiroId' => $this->id_parceiro,
            'recebida' => $this->ped_recebida,
            'dataRecebida' => $this->dt_recebida,
            'faturada' => $this->ped_faturada,
            'dataFaturada' => $this->dt_faturada,
            'numeroFiscal' => $this->num_fiscal,
            'ultimaAtualizacao' => $this->cadPedidos->format('d/m/Y H:i:s'),

            // Dados das Relações (se carregadas)
            'empresa' => new EmpresaResource($this->whenLoaded('empresa')),
            'situacao' => new SituacaoResource($this->whenLoaded('situacao')),
            'titulares' => TitularResource::collection($this->whenLoaded('pedidoTitulares', function() {
                // Mapeia para retornar apenas a coleção de Titulares, e não a tabela pivot.
                return $this->pedidoTitulares->pluck('titular');
            })),
        ];
    }
}
