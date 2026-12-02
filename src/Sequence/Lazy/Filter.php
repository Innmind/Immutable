<?php
declare(strict_types = 1);

namespace Innmind\Immutable\Sequence\Lazy;

use Innmind\Immutable\RegisterCleanup;

/**
 * @internal
 * @template T
 * @implements Source<T>
 */
final class Filter implements Source
{
    /**
     * @param Source<T> $values
     * @param callable(T): bool $predicate
     */
    public function __construct(
        private Source $values,
        private $predicate,
    ) {
    }

    #[\Override]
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
