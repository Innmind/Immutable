<?php
declare(strict_types = 1);

namespace Innmind\Immutable\Sequence\Lazy;

use Innmind\Immutable\RegisterCleanup;

/**
 * @internal
 * @template T
 * @implements Source<T>
 */
final class DropEnd implements Source
{
    /**
     * @param Source<T> $values
     * @param int<0, max> $size
     */
    public function __construct(
        private Source $values,
        private int $size,
    ) {
    }

    #[\Override]
    public function __invoke(RegisterCleanup $register): \Generator
    {
        $buffer = new \SplQueue;
        $buffer->setIteratorMode(\SplQueue::IT_MODE_FIFO);
        $iterator = ($this->values)($register);
        $iterator->rewind();

        while ($iterator->valid()) {
            /** @var T */
            $value = $iterator->current();
            $iterator->next();

            $buffer->enqueue($value);

            if ($buffer->count() > $this->size) {
                yield $buffer->dequeue();
            }
        }
    }
}
