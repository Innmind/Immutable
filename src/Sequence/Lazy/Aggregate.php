<?php
declare(strict_types = 1);

namespace Innmind\Immutable\Sequence\Lazy;

use Innmind\Immutable\{
    Sequence\Aggregate as Aggregate_,
    RegisterCleanup,
};

/**
 * @internal
 * @template T
 * @template A
 * @implements Source<T|A>
 */
final class Aggregate implements Source
{
    /**
     * @param Source<T> $values
     * @param \Closure(T|A, T): Open<A> $map
     */
    public function __construct(
        private Source $values,
        private \Closure $map,
    ) {
    }

    #[\Override]
    public function __invoke(RegisterCleanup $register): \Generator
    {
        $map = $this->map;
        $noop = RegisterCleanup::noop();
        $aggregate = new Aggregate_(($this->values)($noop));
        /** @psalm-suppress MixedArgument */
        $values = $aggregate(
            static fn($a, $b) => $map($a, $b)($register),
        );
        $values->rewind();

        while ($values->valid()) {
            /** @var T */
            $value = $values->current();
            yield $value;
            $values->next();
        }
    }
}
