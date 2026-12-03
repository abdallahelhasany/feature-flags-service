<?php

namespace App\Http\Requests;

use App\Flags\RuleDefinition;
use App\Models\FeatureFlag;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveFlagRequest extends FormRequest
{
    public function authorize(): bool
    {
        $flag = $this->route('flag');

        return $flag instanceof FeatureFlag
            ? $this->user()->can('update', $flag)
            : $this->user()->can('create', FeatureFlag::class);
    }

    /**
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'key' => $this->keyRules(),
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'enabled' => ['required', 'boolean'],
            'rollout_percentage' => ['required', 'numeric', 'between:0,100'],
            'user_targets' => ['nullable', 'array', 'max:200'],
            'user_targets.*.id' => ['required', 'integer', 'exists:users,id'],
            'user_targets.*.value' => ['required', 'boolean'],
            'tenant_targets' => ['nullable', 'array', 'max:200'],
            'tenant_targets.*.id' => ['required', 'integer', 'exists:tenants,id'],
            'tenant_targets.*.value' => ['required', 'boolean'],
            'rules' => ['nullable', 'array', 'max:20'],
            'rules.*.attribute' => ['required', 'string', 'regex:/^[a-z][a-z0-9_]{0,39}$/'],
            'rules.*.operator' => ['required', Rule::in(RuleDefinition::OPERATORS)],
            'rules.*.value' => ['required', 'string', 'max:255'],
            'rules.*.serve' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<int, ValidationRule|string>
     */
    protected function keyRules(): array
    {
        $flag = $this->route('flag');

        if ($flag instanceof FeatureFlag) {
            return ['nullable', Rule::in([$flag->key])];
        }

        return ['required', 'string', 'regex:/^[a-z0-9][a-z0-9._-]{1,62}$/', 'unique:feature_flags,key'];
    }

    /**
     * Validated input shaped for the actions: targets become id => bool maps,
     * and a repeated target id keeps its last value.
     *
     * @return array<string, mixed>
     */
    public function flagData(): array
    {
        $data = $this->validated();
        unset($data['key']);
        if (! $this->route('flag') instanceof FeatureFlag) {
            $data['key'] = $this->validated('key');
        }

        foreach (['user_targets', 'tenant_targets'] as $field) {
            $data[$field] = collect($data[$field] ?? [])
                ->mapWithKeys(fn (array $row) => [(int) $row['id'] => (bool) $row['value']])
                ->all();
        }

        $data['rules'] = array_values($data['rules'] ?? []);
        $data['enabled'] = (bool) $data['enabled'];
        $data['rollout_percentage'] = round((float) $data['rollout_percentage'], 2);

        return $data;
    }
}
