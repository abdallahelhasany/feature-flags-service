<?php

namespace Tests\Concerns;

use App\Actions\Flags\SaveFlag;
use App\Models\FeatureFlag;
use App\Models\User;

trait CreatesFlags
{
    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function makeFlag(string $key, array $overrides = [], ?User $actor = null): FeatureFlag
    {
        $data = array_merge([
            'key' => $key,
            'name' => ucfirst(str_replace('-', ' ', $key)),
            'description' => null,
            'enabled' => true,
            'rollout_percentage' => 0,
            'user_targets' => [],
            'tenant_targets' => [],
            'rules' => [],
        ], $overrides);

        return app(SaveFlag::class)->handle(null, $data, $actor ?? User::factory()->admin()->create());
    }

    /**
     * @return array{attribute: string, operator: string, value: string, serve: bool}
     */
    protected function rule(string $attribute, string $operator, string $value, bool $serve = true): array
    {
        return compact('attribute', 'operator', 'value', 'serve');
    }
}
