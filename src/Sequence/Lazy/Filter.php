<?php
declare(strict_types = 1);

namespace Innmind\Immutable\Sequence\Lazy;

use Innmind\Immutable\RegisterCleanup;

/**
 * @internal
 * @template T
 */
final class Filter
{
    /**
     * @param callable(RegisterCleanup): \Generator<int<0, max>, T> $values
     * @param callable(T): bool $predicate
     */
    public function __construct(
        private $values,
        private $predicate,
    ) {
    }

    /**
     * @return \Generator<T>
     */
    public function __invoke(RegisterCleanup $register): \Generator
    {
        $iterator = ($this->values)($register);
        $iterator->rewind();

        while ($iterator->valid()) {
            /** @var T */
            $value = $iterator->current();

            if (($this->predicate)($value)) {
                yield $value;
            }

            $iterator->next();
        }
    }
}
