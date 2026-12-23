<?php

namespace App\Http\Requests\Ai;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DashboardAiInsightRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:2037-12-31'],
            'date_from' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:2037-12-31'],
            'date_to' => array_merge(
                ['nullable', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:2037-12-31'],
                $this->filled('date_from') ? ['after_or_equal:date_from'] : [],
            ),
            'doctor_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'doctor')],
            'refresh' => ['nullable', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $refresh = $this->input('refresh');
        if (is_string($refresh)) {
            $normalized = strtolower(trim($refresh));
            if (in_array($normalized, ['true', '1', 'yes', 'on'], true)) {
                $this->merge(['refresh' => true]);
            } elseif (in_array($normalized, ['false', '0', 'no', 'off', ''], true)) {
                $this->merge(['refresh' => false]);
            }
        }
    }
}
