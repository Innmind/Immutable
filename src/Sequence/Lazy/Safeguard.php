<?php
declare(strict_types = 1);

namespace Innmind\Immutable\Sequence\Lazy;

use Innmind\Immutable\RegisterCleanup;

/**
 * @internal
 * @template T
 * @template R
 */
final class Safeguard
{
    /**
     * @param callable(RegisterCleanup): \Generator<int<0, max>, T> $values
     * @param R $carry
     * @param callable(R, T): R $assert
     */
    public function __construct(
        private $values,
        private mixed $carry,
        private $assert,
    ) {
    }

    /**
     * @return \Generator<T>
     */
    public function __invoke(RegisterCleanup $register): \Generator
    {
        $iterator = ($this->values)($register);
        $iterator->rewind();
        $carry = $this->carry;

        while ($iterator->valid()) {
            /** @var T */
            $value = $iterator->current();
            $carry = ($this->assert)($carry, $value);

            yield $value;

            $iterator->next();
        }
    }
}
