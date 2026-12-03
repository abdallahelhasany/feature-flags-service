<?php

namespace App\Flags;

final readonly class Evaluation
{
    public function __construct(
        public bool $enabled,
        public Reason $reason,
        public ?int $bucket = null,
    ) {}

    /**
     * @return array{enabled: bool, reason: string, bucket: int|null}
     */
    public function toArray(): array
    {
        return [
            'enabled' => $this->enabled,
            'reason' => $this->reason->value,
            'bucket' => $this->bucket,
        ];
    }
}
