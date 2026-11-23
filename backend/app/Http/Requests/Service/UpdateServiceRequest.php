<?php

namespace App\Http\Requests\Service;

class UpdateServiceRequest extends StoreServiceRequest
{
    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name'             => ['sometimes', 'required', 'string', 'max:255'],
            'category'         => ['sometimes', 'required', 'string', 'max:100'],
            'price'            => ['sometimes', 'required', 'numeric', 'min:0', 'max:9999999999.99'],
            'duration_minutes' => ['sometimes', 'required', 'integer', 'min:5', 'max:1440'],
            'is_active'        => ['sometimes', 'boolean'],
        ];
    }
}
