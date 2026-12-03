<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\Concerns\CreatesFlags;
use Tests\TestCase;

class HelpersTest extends TestCase
{
    use CreatesFlags;
    use RefreshDatabase;

    public function test_blade_directive_renders_the_matching_branch(): void
    {
        $template = "@feature('shiny') on @else off @endfeature";

        $member = User::factory()->create();
        $this->makeFlag('shiny', ['user_targets' => [$member->id => true]]);

        $this->actingAs($member);
        $this->assertSame('on', trim(Blade::render($template)));

        $this->actingAs(User::factory()->create());
        $this->assertSame('off', trim(Blade::render($template)));
    }

    public function test_blade_directive_is_off_for_guests_and_unknown_flags(): void
    {
        $this->makeFlag('shiny', ['rollout_percentage' => 50]);

        $this->assertSame('off', trim(Blade::render("@feature('shiny') on @else off @endfeature")));
        $this->assertSame('off', trim(Blade::render("@feature('nope') on @else off @endfeature")));
    }

    public function test_flags_me_returns_the_current_values_for_the_signed_in_user(): void
    {
        $member = User::factory()->create();
        $this->makeFlag('mine', ['user_targets' => [$member->id => true]]);
        $this->makeFlag('not-mine');

        $this->actingAs($member)->getJson('/flags/me')
            ->assertOk()
            ->assertExactJson(['mine' => true, 'not-mine' => false]);
    }

    public function test_flags_me_requires_a_session(): void
    {
        $this->getJson('/flags/me')->assertUnauthorized();
    }

    public function test_pages_embed_the_flag_bootstrap_for_the_javascript_helper(): void
    {
        $tenant = Tenant::factory()->create();
        $member = User::factory()->create(['tenant_id' => $tenant->id]);
        $this->makeFlag('beta-search', ['tenant_targets' => [$tenant->id => true]]);
        $this->makeFlag('dark-mode');

        $this->actingAs($member)->get(route('playground'))
            ->assertOk()
            ->assertSee('window.FEATURE_FLAGS = {"beta-search":true,"dark-mode":false}', false)
            ->assertSee('js/flags.js', false)
            ->assertSee('Abdallah Elhasany | عبدالله الحسني');
    }

    public function test_flag_keys_cannot_break_out_of_the_inline_script(): void
    {
        $this->makeFlag('safe-key');
        $member = User::factory()->create();

        $html = $this->actingAs($member)->get(route('playground'))->getContent();

        $this->assertStringNotContainsString('</script><script>alert', $html);
    }

    public function test_playground_lists_why_each_flag_is_on_or_off(): void
    {
        $member = User::factory()->create(['country' => 'EG']);
        $this->makeFlag('regional', ['rules' => [$this->rule('country', 'equals', 'EG')]]);

        $this->actingAs($member)->get(route('playground'))->assertOk()->assertSee('regional')->assertSee('Attribute rule');
    }

    public function test_error_pages_use_the_house_layout(): void
    {
        $this->get('/definitely-missing')->assertNotFound()->assertSee('Page not found')->assertSee('Abdallah Elhasany');
    }
}
