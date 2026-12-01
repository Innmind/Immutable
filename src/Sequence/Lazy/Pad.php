<?php
declare(strict_types = 1);

namespace Innmind\Immutable\Sequence\Lazy;

use Innmind\Immutable\RegisterCleanup;

/**
 * @internal
 * @template T
 */
final class Pad
{
    /**
     * @param callable(RegisterCleanup): \Generator<int<0, max>, T> $values
     * @param int<0, max> $size
     * @param T $element
     */
    public function __construct(
        private $values,
        private int $size,
        private mixed $element,
    ) {
    }

    /**
     * @return \Generator<T>
     */
    public function __invoke(RegisterCleanup $register): \Generator
    {
        $size = $this->size;
        $iterator = ($this->values)($register);
        $iterator->rewind();

        while ($iterator->valid()) {
            /** @var T */
            $value = $iterator->current();
            yield $value;
            --$size;
            $iterator->next();
        }

        while ($size > 0) {
            yield $this->element;
            --$size;
        }
    }
}
