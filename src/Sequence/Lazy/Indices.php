<?php
declare(strict_types = 1);

namespace Innmind\Immutable\Sequence\Lazy;

use Innmind\Immutable\RegisterCleanup;

/**
 * @internal
 * @template T
 * @implements Source<int<0, max>>
 */
final class Indices implements Source
{
    /**
     * @param Source<T> $values
     */
    public function __construct(
        private Source $values,
    ) {
    }

    #[\Override]
    public function __invoke(RegisterCleanup $register): \Generator
    {
        $index = 0;
        $iterator = ($this->values)($register);
        $iterator->rewind();

        while ($iterator->valid()) {
            yield $index++;
            $iterator->next();
        }
    }
}
