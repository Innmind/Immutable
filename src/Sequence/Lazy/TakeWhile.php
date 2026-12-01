<?php
declare(strict_types = 1);

namespace Innmind\Immutable\Sequence\Lazy;

use Innmind\Immutable\RegisterCleanup;

/**
 * @internal
 * @template T
 */
final class TakeWhile
{
    /**
     * @param callable(RegisterCleanup): \Generator<int<0, max>, T> $values
     * @param callable(T): bool $condition
     */
    public function __construct(
        private $values,
        private $condition,
    ) {
    }

    /**
     * @return \Generator<T>
     */
    public function __invoke(RegisterCleanup $register): \Generator
    {
        // We intercept the registering of the cleanup function here
        // because this generator can be stopped when we reach the number
        // of elements to take so we have to cleanup here. In this case
        // the parent sequence may not need to cleanup as it could
        // iterate over the whole generator but this inner one still
        // needs to free resources correctly
        $middleware = $register->push();
        $iterator = ($this->values)($middleware);

        while ($iterator->valid()) {
            /** @var T */
            $value = $iterator->current();

            if (!($this->condition)($value)) {
                $middleware->cleanup();
                $register->pop();

                return;
            }

            yield $value;
            $iterator->next();
        }
    }
}
