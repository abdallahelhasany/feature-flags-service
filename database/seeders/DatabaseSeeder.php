<?php

namespace Database\Seeders;

use App\Actions\Flags\SaveFlag;
use App\Actions\Flags\SetKillSwitch;
use App\Models\FeatureFlag;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    private const FIRST = ['Maya', 'Omar', 'Salma', 'Youssef', 'Hana', 'Tarek', 'Dina', 'Ziad', 'Rania', 'Adam'];

    private const LAST = ['Ibrahim', 'Nasser', 'Khalil', 'Fathy', 'Barakat', 'Saleh', 'Hamdy', 'Mostafa'];

    private const COUNTRIES = ['EG', 'SA', 'AE', 'DE', 'US'];

    public function run(SaveFlag $save, SetKillSwitch $killSwitch): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Nadia Farouk', 'email' => 'admin@flags.test', 'country' => 'EG']);
        User::factory()->editor()->create(['name' => 'Karim Saad', 'email' => 'editor@flags.test', 'country' => 'EG']);
        User::factory()->viewer()->create(['name' => 'Laila Mansour', 'email' => 'viewer@flags.test', 'country' => 'AE']);

        $tenants = collect([
            ['Acme Corp', 'acme', 'enterprise'],
            ['Globex', 'globex', 'pro'],
            ['Initech', 'initech', 'free'],
            ['Umbrella Labs', 'umbrella', 'pro'],
        ])->map(fn ($t) => Tenant::create(['name' => $t[0], 'slug' => $t[1], 'plan' => $t[2]]));

        foreach ($tenants as $t => $tenant) {
            foreach (range(0, 9) as $i) {
                $first = self::FIRST[$i];
                $last = self::LAST[($i + $t * 3) % count(self::LAST)];

                User::factory()->create([
                    'name' => "{$first} {$last}",
                    'email' => $t === 0 && $i === 0 ? 'maya@acme.test' : strtolower("{$first}.{$last}.{$i}@{$tenant->slug}.test"),
                    'tenant_id' => $tenant->id,
                    'country' => self::COUNTRIES[($i + $t) % count(self::COUNTRIES)],
                ]);
            }
        }

        $acme = $tenants[0];
        $initech = $tenants[2];
        $maya = User::where('email', 'maya@acme.test')->firstOrFail();
        $omar = User::where('tenant_id', $initech->id)->orderBy('id')->skip(1)->firstOrFail();

        $save->handle(null, [
            'key' => 'new-checkout',
            'name' => 'New checkout flow',
            'description' => 'Single-page checkout. Enterprise customers get it first, everyone else is rolling in at 30%.',
            'enabled' => true,
            'rollout_percentage' => 30,
            'user_targets' => [$omar->id => false],
            'tenant_targets' => [],
            'rules' => [['attribute' => 'plan', 'operator' => 'equals', 'value' => 'enterprise', 'serve' => true]],
        ], $admin);

        $save->handle(null, [
            'key' => 'dark-mode',
            'name' => 'Dark mode',
            'description' => 'Theme switcher in account settings. Fully rolled out.',
            'enabled' => true,
            'rollout_percentage' => 100,
            'user_targets' => [],
            'tenant_targets' => [],
            'rules' => [],
        ], $admin);

        $save->handle(null, [
            'key' => 'beta-search',
            'name' => 'Beta search',
            'description' => 'Typo-tolerant search. Acme Corp is the design partner, plus 20% of other accounts.',
            'enabled' => true,
            'rollout_percentage' => 20,
            'user_targets' => [],
            'tenant_targets' => [$acme->id => true],
            'rules' => [],
        ], $admin);

        $save->handle(null, [
            'key' => 'regional-pricing',
            'name' => 'Regional pricing',
            'description' => 'Local currency pricing for Egypt and Saudi Arabia only.',
            'enabled' => true,
            'rollout_percentage' => 0,
            'user_targets' => [$maya->id => true],
            'tenant_targets' => [],
            'rules' => [['attribute' => 'country', 'operator' => 'in', 'value' => 'EG,SA', 'serve' => true]],
        ], $admin);

        $save->handle(null, [
            'key' => 'legacy-export',
            'name' => 'Legacy CSV export',
            'description' => 'Old export path. Killed after it caused timeouts on large accounts.',
            'enabled' => true,
            'rollout_percentage' => 100,
            'user_targets' => [],
            'tenant_targets' => [],
            'rules' => [],
        ], $admin);

        $killSwitch->handle(FeatureFlag::where('key', 'legacy-export')->firstOrFail(), true, $admin);

        $save->handle(null, [
            'key' => 'ai-assistant',
            'name' => 'AI assistant',
            'description' => 'Drafting assistant. Not enabled yet, kept ready for the next release.',
            'enabled' => false,
            'rollout_percentage' => 10,
            'user_targets' => [],
            'tenant_targets' => [],
            'rules' => [],
        ], $admin);
    }
}
