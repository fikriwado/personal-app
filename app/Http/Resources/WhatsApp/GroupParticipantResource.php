<?php

namespace App\Http\Resources\WhatsApp;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @property-read array{jid: string, phone: string|null, name: string|null, is_admin: bool} $resource
 */
class GroupParticipantResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'jid' => $this->resource['jid'],
            'phone' => $this->resource['phone'],
            'name' => $this->resource['name'],
            'is_admin' => $this->resource['is_admin'],
        ];
    }
}
