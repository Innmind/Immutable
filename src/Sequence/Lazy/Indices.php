<?php
declare(strict_types = 1);

namespace Innmind\Immutable\Sequence\Lazy;

use Innmind\Immutable\RegisterCleanup;

/**
 * @internal
 * @template T
 */
final class Indices
{
    /**
     * @param callable(RegisterCleanup): \Generator<int<0, max>, T> $values
     */
    public function __construct(
        private $values,
    ) {
    }

    /**
     * @return \Generator<int<0, max>>
     */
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
