<?php

namespace App\Http\Requests;

use App\Models\FeatureFlag;

class PreviewFlagRequest extends SaveFlagRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', FeatureFlag::class);
    }

    public function rules(): array
    {
        return [...parent::rules(), 'name' => ['nullable', 'string', 'max:120']];
    }

    protected function keyRules(): array
    {
        return ['nullable', 'string', 'max:64'];
    }
}
