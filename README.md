# Feature Flags Service

A feature flag service for Laravel 13. Turn features on or off per user, per tenant or by attribute, roll them out gradually with a percentage, and stop everything with a kill switch. Every change is audited, and a dashboard shows who would get a flag before you save it.

Built by Abdallah Elhasany.

## What it does

- Flags with a key, a name, a description and an enabled state.
- Targeting by user, by tenant, by attribute rules and by percentage rollout.
- Deterministic bucketing. The same user always lands in the same bucket for a flag, and raising the percentage only adds people, nobody drops out.
- A kill switch that wins over everything, including a 100% rollout and user overrides.
- Evaluation through a PHP facade, a JSON API, a Blade directive and a JavaScript helper.
- An audit log of every change: who, what, when, with the before and after configuration.
- A dashboard to create flags, set targeting and rollout, and see a live preview of which customers get the flag.

## How a flag is decided

Rules are checked in this order. The first one that applies decides.

| Step | Rule | Result |
|---|---|---|
| 1 | Kill switch is on | Off for everyone |
| 2 | Flag is disabled | Off for everyone |
| 3 | User override | The override value |
| 4 | Tenant override | The override value |
| 5 | Attribute rules, in order | The `serve` value of the first matching rule |
| 6 | Percentage rollout | On when the user's bucket is below the percentage |

### Bucketing

`bucket = first 32 bits of sha256("<flag key>:user:<id>") mod 10000`. A flag is on for a user when `bucket < percentage * 100`. The bucket depends only on the flag key and the user id, so:

- the same user gets the same answer on every request and every server,
- going from 20% to 40% keeps everyone who was already in,
- two flags bucket users independently, so the same 10% of users are not always the guinea pigs.

When there is no user, the tenant id is the bucketing identity. With no identity at all, a partial rollout is off and a 100% rollout is on.

### Attribute rules

A rule is `attribute operator value -> serve on/off`. Operators: `equals`, `not_equals`, `in`, `not_in` (comma separated list), `gt`, `gte`, `lt`, `lte` (numeric). Text comparison ignores case and surrounding spaces. A missing attribute never matches, not even `not_equals`.

For a `User` the built-in attributes are `plan` (from the tenant), `country`, `role` and `email_domain`. You can pass more per call, for example `app_version`.

## Install and run

Requirements: PHP 8.3, Composer. SQLite is used for the demo. The migrations are plain schema builder code and run on MySQL as well.

```bash
composer setup
composer dev        # http://localhost:8007
```

`composer setup` installs dependencies, creates `.env`, generates the app key, creates the SQLite file and seeds demo data.

Demo accounts, all with the password `password`:

| Account | Role | Can do |
|---|---|---|
| admin@flags.test | admin | everything, including delete |
| editor@flags.test | editor | create and edit flags, kill switch |
| viewer@flags.test | viewer | read only |
| maya@acme.test | member | playground only |

Run the tests:

```bash
php artisan test
```

GitHub Actions runs the same suite on every push and pull request (`.github/workflows/tests.yml`).

## Using flags in PHP

```php
use App\Facades\Flags;

// Uses the signed-in user when no subject is given
if (Flags::active('new-checkout')) {
    // ...
}

// A specific user, plus extra attributes for the rules
Flags::active('new-checkout', $user);
Flags::active('mobile-redesign', $user, ['app_version' => 6]);

// Without a user: a tenant, or just attributes
Flags::active('beta-search', ['tenant_id' => 12]);
Flags::active('beta-channel', ['attributes' => ['channel' => 'beta']]);

// Why was it on or off?
$result = Flags::evaluate('new-checkout', $user);
$result->enabled;      // bool
$result->reason;       // App\Flags\Reason::Rollout, ::KillSwitch, ::UserTarget ...
$result->bucket;       // 0-9999 for partial rollouts

// Every flag at once
Flags::all($user);     // array<string, Evaluation>
```

Unknown flags evaluate to off with the reason `unknown_flag`. Flag definitions are cached under one cache key. Saving a flag, flipping the kill switch or deleting a flag clears it, so changes apply on the next evaluation.

## Blade

```blade
@feature('new-checkout')
    <x-new-checkout />
@else
    <x-classic-checkout />
@endfeature
```

## JavaScript

Put `@flagsScript` and `public/js/flags.js` on the page (the layout does this for signed-in users). The script prints the current user's values into `window.FEATURE_FLAGS`.

```html
<div data-flag="beta-search" hidden>Beta search is on.</div>
<div data-flag-off="beta-search" hidden>Beta search is off.</div>

<script>
  if (Flags.enabled('dark-mode')) { /* ... */ }

  // Pull fresh values for the signed-in user (GET /flags/me) and re-apply the markup
  Flags.refresh().then(flags => console.log(flags));
</script>
```

## HTTP API

`POST /api/v1/evaluate` for server-to-server use. Send the key from `FLAGS_API_KEY` as a Bearer token. If the variable is empty the endpoint answers 503. The key in `.env.example` is a demo value, set your own secret before deploying.

```bash
curl -X POST http://localhost:8007/api/v1/evaluate \
  -H "Authorization: Bearer demo-flags-api-key" \
  -H "Content-Type: application/json" \
  -d '{"user_id": 4, "attributes": {"app_version": 6}, "flags": ["new-checkout", "beta-search"]}'
```

```json
{
  "flags": {
    "new-checkout": { "enabled": true, "reason": "attribute_rule" },
    "beta-search": { "enabled": false, "reason": "not_in_rollout" }
  }
}
```

Body fields, all optional: `user_id`, `tenant_id`, `attributes` (scalars), `flags` (limit the answer to these keys). The browser helper does not use this endpoint, so the key never reaches a browser.

## Dashboard

- `/flags` lists flags with state, rollout, overrides and the last change.
- `/flags/create` and `/flags/{key}/edit` edit details, rollout, user and tenant overrides and attribute rules. The preview panel evaluates the form as it is, saved or not, against every customer and shows the count and the reason for each result.
- `/audit` lists every change with the actor, the time and a summary. Filter by flag key. Entries stay after a flag is deleted.
- `/playground` shows the flags for the signed-in user through the facade, the Blade directive and the JavaScript helper.

Roles: admins can do everything, editors can create and edit flags and use the kill switch, viewers are read only, members only see the playground.

## Structure

```
app/Flags/            Evaluator, Bucketer, rules, cache store, FlagManager (the facade target)
app/Actions/Flags/    SaveFlag, SetKillSwitch, DeleteFlag, RecordFlagAudit
app/Http/Requests/    Form Requests for flags, preview, API evaluation and login
app/Policies/         FeatureFlagPolicy
database/migrations/  tenants, users, feature_flags, flag_targets, flag_rules, flag_audits
tests/Feature/        bucketing, precedence, attribute targeting, caching, API, dashboard, helpers
```

Every write runs in a transaction together with its audit entry. If the audit write fails, the flag change is rolled back.

## Notes

- The audit log is append-only from the application's point of view: nothing in the code updates or deletes audit rows.
- Rollout percentages accept two decimals (12.5%).
- Switching to MySQL: set `DB_CONNECTION=mysql` and the usual `DB_*` values, then `php artisan migrate --seed`.
