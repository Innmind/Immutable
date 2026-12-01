<?php
declare(strict_types = 1);

namespace Innmind\Immutable\Sequence\Lazy;

use Innmind\Immutable\RegisterCleanup;

/**
 * @internal
 * @template T
 * @template S
 */
final class Map
{
    /**
     * @param callable(RegisterCleanup): \Generator<int<0, max>, T> $values
     * @param callable(T): S $function
     */
    public function __construct(
        private $values,
        private $function,
    ) {
    }

    /**
     * @return \Generator<S>
     */
    public function __invoke(RegisterCleanup $register): \Generator
    {
        $iterator = ($this->values)($register);
        $iterator->rewind();

        while ($iterator->valid()) {
            /** @psalm-suppress PossiblyNullArgument */
            yield ($this->function)($iterator->current());
            $iterator->next();
        }
    }
}
