<?php

namespace Tests\Feature;

use App\Facades\Flags;
use App\Flags\EvaluationContext;
use App\Flags\RuleDefinition;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CreatesFlags;
use Tests\TestCase;

class AttributeTargetingTest extends TestCase
{
    use CreatesFlags;
    use RefreshDatabase;

    /**
     * @return array<string, array{0: string, 1: string, 2: scalar|null, 3: bool}>
     */
    public static function operators(): array
    {
        return [
            'equals match' => ['equals', 'EG', 'EG', true],
            'equals ignores case and spaces' => ['equals', ' eg ', 'EG', true],
            'equals miss' => ['equals', 'SA', 'EG', false],
            'not equals match' => ['not_equals', 'SA', 'EG', true],
            'not equals miss' => ['not_equals', 'EG', 'EG', false],
            'in match' => ['in', 'EG, SA ,AE', 'sa', true],
            'in miss' => ['in', 'EG,SA', 'DE', false],
            'not in match' => ['not_in', 'EG,SA', 'DE', true],
            'not in miss' => ['not_in', 'EG,SA', 'EG', false],
            'gt match' => ['gt', '10', 11, true],
            'gt equal' => ['gt', '10', 10, false],
            'gte equal' => ['gte', '10', 10, true],
            'lt match' => ['lt', '10', '9.5', true],
            'lte miss' => ['lte', '10', 10.5, false],
            'numeric operator on text never matches' => ['gt', '10', 'abc', false],
            'missing attribute never matches equals' => ['equals', 'EG', null, false],
            'missing attribute never matches not equals' => ['not_equals', 'EG', null, false],
            'missing attribute never matches not in' => ['not_in', 'EG', null, false],
            'boolean attribute' => ['equals', 'true', true, true],
        ];
    }

    #[DataProvider('operators')]
    public function test_operator_semantics(string $operator, string $value, mixed $actual, bool $expected): void
    {
        $rule = new RuleDefinition('attr', $operator, $value, true);
        $context = new EvaluationContext(attributes: ['attr' => $actual]);

        $this->assertSame($expected, $rule->matches($context));
    }

    public function test_user_attributes_come_from_the_user_and_their_tenant(): void
    {
        $tenant = Tenant::factory()->create(['plan' => 'enterprise']);
        $user = User::factory()->create(['tenant_id' => $tenant->id, 'country' => 'SA', 'email' => 'lina@Corp.example', 'role' => 'member']);

        $context = EvaluationContext::from($user);

        $this->assertSame('enterprise', $context->attributes['plan']);
        $this->assertSame('SA', $context->attributes['country']);
        $this->assertSame('corp.example', $context->attributes['email_domain']);
        $this->assertSame('member', $context->attributes['role']);
    }

    public function test_targeting_by_tenant_plan_through_the_facade(): void
    {
        $enterprise = User::factory()->create(['tenant_id' => Tenant::factory()->create(['plan' => 'enterprise'])->id]);
        $free = User::factory()->create(['tenant_id' => Tenant::factory()->create(['plan' => 'free'])->id]);

        $this->makeFlag('enterprise-only', ['rules' => [$this->rule('plan', 'equals', 'enterprise')]]);

        $this->assertTrue(Flags::active('enterprise-only', $enterprise));
        $this->assertFalse(Flags::active('enterprise-only', $free));
    }

    public function test_targeting_by_country_list_and_email_domain(): void
    {
        $egypt = User::factory()->create(['country' => 'EG', 'email' => 'a@electroagency.net']);
        $germany = User::factory()->create(['country' => 'DE', 'email' => 'b@gmail.com']);

        $this->makeFlag('mena', ['rules' => [$this->rule('country', 'in', 'EG,SA,AE')]]);
        $this->makeFlag('staff', ['rules' => [$this->rule('email_domain', 'equals', 'electroagency.net')]]);

        $this->assertTrue(Flags::active('mena', $egypt));
        $this->assertFalse(Flags::active('mena', $germany));
        $this->assertTrue(Flags::active('staff', $egypt));
        $this->assertFalse(Flags::active('staff', $germany));
    }

    public function test_caller_supplied_attributes_extend_and_override_user_attributes(): void
    {
        $user = User::factory()->create(['country' => 'DE']);

        $this->makeFlag('app-version', ['rules' => [$this->rule('app_version', 'gte', '5')]]);
        $this->makeFlag('egypt', ['rules' => [$this->rule('country', 'equals', 'EG')]]);

        $this->assertFalse(Flags::active('app-version', $user));
        $this->assertTrue(Flags::active('app-version', $user, ['app_version' => 6]));
        $this->assertFalse(Flags::active('app-version', $user, ['app_version' => 4]));
        $this->assertTrue(Flags::active('egypt', $user, ['country' => 'EG']));
    }

    public function test_attributes_work_without_any_user(): void
    {
        $this->makeFlag('beta-channel', ['rules' => [$this->rule('channel', 'equals', 'beta')]]);

        $this->assertTrue(Flags::active('beta-channel', ['attributes' => ['channel' => 'beta']]));
        $this->assertFalse(Flags::active('beta-channel', ['attributes' => ['channel' => 'stable']]));
        $this->assertFalse(Flags::active('beta-channel'));
    }
}
