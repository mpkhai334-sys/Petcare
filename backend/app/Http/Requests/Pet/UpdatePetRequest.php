<?php

namespace App\Http\Requests\Pet;

use Illuminate\Validation\Rule;

class UpdatePetRequest extends StorePetRequest
{
    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'owner_id'   => ['sometimes', 'required', 'integer', 'exists:owners,id'],
            'name'       => ['sometimes', 'required', 'string', 'max:255'],
            'species'    => ['sometimes', 'required', 'string', Rule::in(['dog', 'cat', 'other'])],
            'breed'      => ['nullable', 'string', 'max:255'],
            'gender'     => ['sometimes', 'required', 'string', Rule::in(['male', 'female'])],
            'birth_date' => ['nullable', 'date', 'before_or_equal:today'],
            'weight'     => ['nullable', 'numeric', 'min:0.01', 'max:9999.99'],
            'notes'      => ['nullable', 'string', 'max:2000'],
        ];
    }
}
