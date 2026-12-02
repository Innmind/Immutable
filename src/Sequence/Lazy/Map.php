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
final class Map implements Source
{
    /**
     * @param Source<T> $values
     * @param callable(T): S $function
     */
    public function __construct(
        private Source $values,
        private $function,
    ) {
    }

    #[\Override]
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
