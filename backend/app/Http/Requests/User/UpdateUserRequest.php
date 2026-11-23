<?php

namespace App\Http\Requests\User;

use Illuminate\Validation\Rule;

class UpdateUserRequest extends StoreUserRequest
{
    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name'           => ['sometimes', 'required', 'string', 'max:255'],
            'email'          => ['sometimes', 'required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->route('user'))],
            'password'       => ['nullable', 'string', 'min:8', 'max:128'],
            'role'           => ['sometimes', 'required', 'string', Rule::in(['admin', 'doctor'])],
            'specialization' => ['nullable', 'string', 'max:255'],
            'is_active'      => ['sometimes', 'boolean'],
        ];
    }
}
