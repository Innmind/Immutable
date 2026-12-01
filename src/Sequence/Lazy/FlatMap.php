<?php
declare(strict_types = 1);

namespace Innmind\Immutable\Sequence\Lazy;

use Innmind\Immutable\RegisterCleanup;

/**
 * @internal
 * @template T
 * @template S
 */
final class FlatMap
{
    /**
     * @param callable(RegisterCleanup): \Generator<int<0, max>, T> $values
     * @param \Closure(T): Open<S> $map
     */
    public function __construct(
        private $values,
        private \Closure $map,
    ) {
    }

    /**
     * @return \Generator<S>
     */
    public function __invoke(RegisterCleanup $register): \Generator
    {
        $outer = ($this->values)($register);
        $outer->rewind();

        while ($outer->valid()) {
            /** @psalm-suppress PossiblyNullArgument */
            $inner = ($this->map)($outer->current())(
                $register->push(),
            );
            $inner->rewind();

            while ($inner->valid()) {
                yield $inner->current();
                $inner->next();
            }

            $outer->next();
        }
    }
}
