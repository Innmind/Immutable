<?php
declare(strict_types = 1);

namespace Innmind\Immutable\Sequence\Lazy;

use Innmind\Immutable\RegisterCleanup;

/**
 * @internal
 * @template T
 * @implements Source<T>
 */
final class TakeEnd implements Source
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
        /** @var \SplQueue<T> */
        $buffer = new \SplQueue;
        $buffer->setIteratorMode(\SplQueue::IT_MODE_FIFO);
        $iterator = ($this->values)($register);
        $iterator->rewind();

        while ($iterator->valid()) {
            /** @psalm-suppress PossiblyNullArgument */
            $buffer->enqueue($iterator->current());

            if ($buffer->count() > $this->size) {
                $buffer->dequeue();
            }

            $iterator->next();
        }

        foreach ($buffer as $value) {
            yield $value;
        }
    }
}
