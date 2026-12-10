<?php

namespace App\Http\Requests\Room;

use Illuminate\Contracts\Validation\ValidationRule;

class UpdateRoomRequest extends StoreRoomRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'type' => ['sometimes', 'required', 'string', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
