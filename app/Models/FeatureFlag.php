<?php

namespace App\Models;

use Database\Factories\FeatureFlagFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeatureFlag extends Model
{
    /** @use HasFactory<FeatureFlagFactory> */
    use HasFactory;

    protected $fillable = ['key', 'name', 'description', 'enabled', 'kill_switch', 'rollout_percentage'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'kill_switch' => 'boolean',
            'rollout_percentage' => 'float',
        ];
    }

    /**
     * @return HasMany<FlagTarget, $this>
     */
    public function targets(): HasMany
    {
        return $this->hasMany(FlagTarget::class);
    }

    /**
     * @return HasMany<FlagRule, $this>
     */
    public function rules(): HasMany
    {
        return $this->hasMany(FlagRule::class)->orderBy('position');
    }

    /**
     * Route model binding uses the key, so URLs read /flags/new-checkout.
     */
    public function getRouteKeyName(): string
    {
        return 'key';
    }
}
