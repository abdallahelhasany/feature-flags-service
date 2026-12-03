<?php

namespace App\Flags;

final readonly class RuleDefinition
{
    public const OPERATORS = ['equals', 'not_equals', 'in', 'not_in', 'gt', 'gte', 'lt', 'lte'];

    public function __construct(
        public string $attribute,
        public string $operator,
        public string $value,
        public bool $serve,
    ) {}

    public function matches(EvaluationContext $context): bool
    {
        $actual = $context->attributes[$this->attribute] ?? null;

        if ($actual === null || $actual === '') {
            return false;
        }

        $actual = (string) (is_bool($actual) ? ($actual ? 'true' : 'false') : $actual);

        return match ($this->operator) {
            'equals' => $this->same($actual, $this->value),
            'not_equals' => ! $this->same($actual, $this->value),
            'in' => $this->inList($actual),
            'not_in' => ! $this->inList($actual),
            'gt' => $this->numeric($actual) && (float) $actual > (float) $this->value,
            'gte' => $this->numeric($actual) && (float) $actual >= (float) $this->value,
            'lt' => $this->numeric($actual) && (float) $actual < (float) $this->value,
            'lte' => $this->numeric($actual) && (float) $actual <= (float) $this->value,
            default => false,
        };
    }

    /**
     * @return array{attribute: string, operator: string, value: string, serve: bool}
     */
    public function toArray(): array
    {
        return [
            'attribute' => $this->attribute,
            'operator' => $this->operator,
            'value' => $this->value,
            'serve' => $this->serve,
        ];
    }

    private function same(string $a, string $b): bool
    {
        return mb_strtolower(trim($a)) === mb_strtolower(trim($b));
    }

    private function inList(string $actual): bool
    {
        foreach (explode(',', $this->value) as $item) {
            if ($this->same($actual, $item)) {
                return true;
            }
        }

        return false;
    }

    private function numeric(string $actual): bool
    {
        return is_numeric($actual) && is_numeric($this->value);
    }
}
