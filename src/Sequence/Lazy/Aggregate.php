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
 */
final class Aggregate
{
    /**
     * @param callable(RegisterCleanup): \Generator<int<0, max>, T> $values
     * @param \Closure(T|A, T): Open<A> $map
     */
    public function __construct(
        private $values,
        private \Closure $map,
    ) {
    }

    /**
     * @return \Generator<T|A>
     */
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
