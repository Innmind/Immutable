<?php
declare(strict_types = 1);

namespace Innmind\Immutable\Sequence\Lazy;

use Innmind\Immutable\RegisterCleanup;

/**
 * @internal
 * @template T
 */
final class Add
{
    /**
     * @param callable(RegisterCleanup): \Generator<int<0, max>, T> $values
     * @param T $element
     */
    public function __construct(
        private $values,
        private mixed $element,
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
            yield $value;
            $iterator->next();
        }

        yield $this->element;
    }
}
