<?php
declare(strict_types = 1);

namespace Innmind\Immutable\Sequence\Lazy;

use Innmind\Immutable\RegisterCleanup;

/**
 * @internal
 * @template T
 */
final class DropEnd
{
    /**
     * @param callable(RegisterCleanup): \Generator<int<0, max>, T> $values
     * @param int<0, max> $size
     */
    public function __construct(
        private $values,
        private int $size,
    ) {
    }

    /**
     * @return \Generator<T>
     */
    public function __invoke(RegisterCleanup $register): \Generator
    {
        $buffer = new \SplQueue;
        $buffer->setIteratorMode(\SplQueue::IT_MODE_FIFO);
        $iterator = ($this->values)($register);
        $iterator->rewind();

        while ($iterator->valid()) {
            $value = $iterator->current();
            $iterator->next();

            $buffer->enqueue($value);

            if ($buffer->count() > $this->size) {
                yield $buffer->dequeue();
            }
        }
    }
}
