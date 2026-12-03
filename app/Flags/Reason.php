<?php

namespace App\Flags;

enum Reason: string
{
    case KillSwitch = 'kill_switch';
    case Disabled = 'disabled';
    case UserTarget = 'user_target';
    case TenantTarget = 'tenant_target';
    case AttributeRule = 'attribute_rule';
    case Rollout = 'rollout';
    case NotInRollout = 'not_in_rollout';
    case NoIdentity = 'no_identity';
    case Default = 'default';
    case UnknownFlag = 'unknown_flag';

    public function label(): string
    {
        return match ($this) {
            self::KillSwitch => 'Kill switch',
            self::Disabled => 'Flag disabled',
            self::UserTarget => 'User override',
            self::TenantTarget => 'Tenant override',
            self::AttributeRule => 'Attribute rule',
            self::Rollout => 'In rollout',
            self::NotInRollout => 'Outside rollout',
            self::NoIdentity => 'No identity to bucket',
            self::Default => 'Default off',
            self::UnknownFlag => 'Unknown flag',
        };
    }
}
