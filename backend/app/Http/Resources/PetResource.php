<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PetResource extends JsonResource
{
    public static function resolvePhotoUrl(?string $path, int $petId, bool $forCustomer = false): ?string
    {
        if (! is_string($path) || trim($path) === '') {
            return null;
        }

        return route($forCustomer ? 'portal.pets.photo' : 'pets.photo', [
            'pet' => $petId,
            'v' => substr(sha1($path), 0, 12),
        ]);
    }

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'owner_id' => $this->owner_id,
            'name' => $this->name,
            'species' => $this->species,
            'breed' => $this->breed,
            'gender' => $this->gender,
            'birth_date' => $this->birth_date?->format('Y-m-d'),
            'weight' => $this->weight !== null ? (float) $this->weight : null,
            'notes' => $this->notes,
            'photo_url' => self::resolvePhotoUrl(
                $this->photo_path,
                (int) $this->id,
                (bool) $request->user()?->isCustomer(),
            ),
            'owner' => new OwnerResource($this->whenLoaded('owner')),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
