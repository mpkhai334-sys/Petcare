<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PetResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'         => $this->id,
            'owner_id'   => $this->owner_id,
            'name'       => $this->name,
            'species'    => $this->species,
            'breed'      => $this->breed,
            'gender'     => $this->gender,
            'birth_date' => $this->birth_date?->format('Y-m-d'),
            'weight'     => $this->weight !== null ? (float) $this->weight : null,
            'notes'      => $this->notes,
            'owner'      => new OwnerResource($this->whenLoaded('owner')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
