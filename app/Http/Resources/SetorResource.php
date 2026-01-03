<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Setor
 */
class SetorResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // Este resource formata a saída para um objeto Setor individual.
        return [
            'id_setor' => $this->id_setor,
            'nm_setor' => $this->nm_setor,
        ];
    }
}
