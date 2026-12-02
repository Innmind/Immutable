<?php
declare(strict_types = 1);

namespace Innmind\Immutable\Sequence\Lazy;

use Innmind\Immutable\RegisterCleanup;

/**
 * @internal
 * @template T
 * @template S
 * @implements Source<S>
 */
final class FlatMap implements Source
{
    /**
     * @param Source<T> $values
     * @param \Closure(T): Open<S> $map
     */
    public function __construct(
        private Source $values,
        private \Closure $map,
    ) {
    }

    #[\Override]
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
