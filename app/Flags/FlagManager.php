<?php

namespace App\Flags;

use Illuminate\Contracts\Auth\Factory as AuthFactory;

/**
 * Entry point behind the Flags facade, the Blade directive and the API.
 */
final class FlagManager
{
    public function __construct(
        private readonly FlagStore $store,
        private readonly FlagEvaluator $evaluator,
        private readonly AuthFactory $auth,
    ) {}

    /**
     * @param  array<string, scalar|null>  $attributes
     */
    public function active(string $key, mixed $subject = null, array $attributes = []): bool
    {
        return $this->evaluate($key, $subject, $attributes)->enabled;
    }

    /**
     * @param  array<string, scalar|null>  $attributes
     */
    public function evaluate(string $key, mixed $subject = null, array $attributes = []): Evaluation
    {
        $definition = $this->store->find($key);

        if ($definition === null) {
            return new Evaluation(false, Reason::UnknownFlag);
        }

        return $this->evaluator->evaluate($definition, $this->context($subject, $attributes));
    }

    /**
     * Evaluates every flag, or only the given keys, for one subject.
     *
     * @param  list<string>|null  $keys
     * @param  array<string, scalar|null>  $attributes
     * @return array<string, Evaluation>
     */
    public function all(mixed $subject = null, array $attributes = [], ?array $keys = null): array
    {
        $context = $this->context($subject, $attributes);
        $definitions = $this->store->all();
        $result = [];

        foreach ($keys ?? array_keys($definitions) as $key) {
            $result[$key] = isset($definitions[$key])
                ? $this->evaluator->evaluate($definitions[$key], $context)
                : new Evaluation(false, Reason::UnknownFlag);
        }

        return $result;
    }

    public function flush(): void
    {
        $this->store->flush();
    }

    /**
     * @param  array<string, scalar|null>  $attributes
     */
    private function context(mixed $subject, array $attributes): EvaluationContext
    {
        return EvaluationContext::from($subject ?? $this->auth->guard()->user(), $attributes);
    }
}
