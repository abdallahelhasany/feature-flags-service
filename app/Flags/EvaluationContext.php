<?php

namespace App\Flags;

use App\Models\User;

final readonly class EvaluationContext
{
    /**
     * @param  array<string, scalar|null>  $attributes
     */
    public function __construct(
        public ?int $userId = null,
        public ?int $tenantId = null,
        public array $attributes = [],
    ) {}

    /**
     * Builds a context from a user, an id/tenant array, or an existing context.
     *
     * @param  array<string, scalar|null>  $extraAttributes
     */
    public static function from(mixed $subject, array $extraAttributes = []): self
    {
        if ($subject instanceof self) {
            return new self($subject->userId, $subject->tenantId, [...$subject->attributes, ...$extraAttributes]);
        }

        if ($subject instanceof User) {
            $tenant = $subject->tenant;

            return new self(
                $subject->getKey(),
                $subject->tenant_id,
                [
                    'role' => $subject->role,
                    'country' => $subject->country,
                    'plan' => $tenant?->plan,
                    'email_domain' => str($subject->email)->after('@')->lower()->value(),
                    ...$extraAttributes,
                ],
            );
        }

        if (is_array($subject)) {
            return new self(
                isset($subject['user_id']) ? (int) $subject['user_id'] : null,
                isset($subject['tenant_id']) ? (int) $subject['tenant_id'] : null,
                [...($subject['attributes'] ?? []), ...$extraAttributes],
            );
        }

        return new self(null, null, $extraAttributes);
    }

    /**
     * The identity used for percentage bucketing: the user when known, else the tenant.
     */
    public function bucketingIdentity(): ?string
    {
        if ($this->userId !== null) {
            return 'user:'.$this->userId;
        }

        return $this->tenantId !== null ? 'tenant:'.$this->tenantId : null;
    }
}
