<?php
declare(strict_types = 1);

namespace Innmind\Immutable\Sequence\Lazy;

use Innmind\Immutable\RegisterCleanup;

/**
 * @internal
 * @template T
 * @implements Source<T>
 */
final class Distinct implements Source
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
        /** @var list<T> */
        $uniques = [];
        $iterator = ($this->values)($register);
        $iterator->rewind();

        while ($iterator->valid()) {
            /** @var T */
            $value = $iterator->current();

            if (!\in_array($value, $uniques, true)) {
                $uniques[] = $value;

                yield $value;
            }

            $iterator->next();
        }
    }
}
