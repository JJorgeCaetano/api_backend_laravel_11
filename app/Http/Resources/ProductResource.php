<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'name' => $this->name,
            'description' => $this->description,
            'price' => number_format($this->price, 2, ',', '.'), // Formatted price
            'stock' => (int) $this->stock,
            'status' => $this->status, // Boolean value
            // Handle null values for created_at and updated_at
            'created_at' => $this->created_at->format('d/m/Y H:i:s'),
            'updated_at' => $this->updated_at->format('d/m/Y H:i:s'),
            'user' => $this->user_id, // Custom key name
             'user' => new UserResource($this->whenLoaded('user')), // Include user data if loaded
        ];
    }
/**
     * Get additional data that should be returned with the resource array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array<string, mixed>
     */
    public function with(Request $request): array
    {
        return [
            'status' => 'success',
            'message' => 'Detalhes do produto recuperados com sucesso.',
            'meta' => [
                'server_time' => now()->toDateTimeString(),
                'api_version' => '1.0',
            ],
        ];
    }

    
}
