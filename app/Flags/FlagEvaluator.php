<?php

namespace App\Flags;

/**
 * Precedence, first match wins:
 *   1. kill switch (always off)
 *   2. flag disabled (off)
 *   3. user override
 *   4. tenant override
 *   5. attribute rules, in order
 *   6. percentage rollout
 */
final class FlagEvaluator
{
    public function __construct(private readonly Bucketer $bucketer = new Bucketer) {}

    public function evaluate(FlagDefinition $flag, EvaluationContext $context): Evaluation
    {
        if ($flag->killSwitch) {
            return new Evaluation(false, Reason::KillSwitch);
        }

        if (! $flag->enabled) {
            return new Evaluation(false, Reason::Disabled);
        }

        if ($context->userId !== null && array_key_exists($context->userId, $flag->userTargets)) {
            return new Evaluation($flag->userTargets[$context->userId], Reason::UserTarget);
        }

        if ($context->tenantId !== null && array_key_exists($context->tenantId, $flag->tenantTargets)) {
            return new Evaluation($flag->tenantTargets[$context->tenantId], Reason::TenantTarget);
        }

        foreach ($flag->rules as $rule) {
            if ($rule->matches($context)) {
                return new Evaluation($rule->serve, Reason::AttributeRule);
            }
        }

        return $this->rollout($flag, $context);
    }

    private function rollout(FlagDefinition $flag, EvaluationContext $context): Evaluation
    {
        $percentage = $flag->rolloutPercentage;

        if ($percentage <= 0) {
            return new Evaluation(false, Reason::Default);
        }

        if ($percentage >= 100) {
            return new Evaluation(true, Reason::Rollout);
        }

        $identity = $context->bucketingIdentity();

        if ($identity === null) {
            return new Evaluation(false, Reason::NoIdentity);
        }

        $bucket = $this->bucketer->bucket($flag->key, $identity);

        return $bucket < $this->bucketer->threshold($percentage)
            ? new Evaluation(true, Reason::Rollout, $bucket)
            : new Evaluation(false, Reason::NotInRollout, $bucket);
    }
}
