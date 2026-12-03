<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class EvaluateFlagsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'tenant_id' => ['nullable', 'integer', 'exists:tenants,id'],
            'attributes' => ['nullable', 'array', 'max:30'],
            'attributes.*' => ['nullable', function (string $attribute, mixed $value, \Closure $fail): void {
                if ($value !== null && ! is_scalar($value)) {
                    $fail('Each attribute must be a string, number or boolean.');
                }
            }],
            'flags' => ['nullable', 'array', 'max:100'],
            'flags.*' => ['string', 'max:64'],
        ];
    }
}
