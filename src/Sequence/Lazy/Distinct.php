<?php
declare(strict_types = 1);

namespace Innmind\Immutable\Sequence\Lazy;

use Innmind\Immutable\RegisterCleanup;

/**
 * @internal
 * @template T
 */
final class Distinct
{
    /**
     * @param callable(RegisterCleanup): \Generator<int<0, max>, T> $values
     */
    public function __construct(
        private $values,
    ) {
    }

    /**
     * @return \Generator<T>
     */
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
