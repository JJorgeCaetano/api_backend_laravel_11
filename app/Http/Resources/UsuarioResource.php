<?php

namespace App\Http\Resources;


use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UsuarioResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id_usuario,
            'nm_usuario' => $this->nm_usuario,
            'nomeContato' => $this->nm_contato_mrs,
            'ativo' => $this->usuario_ativo,
            'permissoes' => $this->permissoes,
            'logado' => $this->logado,
            'ultimoLogin' => $this->last_login->format('d/m/Y H:i:s'),
            'consultorAgenda' => $this->consultor_agenda,
            'perfilId' => $this->id_perfil_1,
            'dataCadastro' => $this->cad_usuario->format('d/m/Y H:i:s'),
        ];
    }
}
