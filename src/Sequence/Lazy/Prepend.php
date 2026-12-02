<?php
declare(strict_types = 1);

namespace Innmind\Immutable\Sequence\Lazy;

use Innmind\Immutable\RegisterCleanup;

/**
 * @internal
 * @template T
 * @implements Source<T>
 */
final class Prepend implements Source
{
    /**
     * @param Source<T> $values
     * @param Open<T> $previous
     */
    public function __construct(
        private Source $values,
        private Open $previous,
    ) {
    }

    #[\Override]
    public function __invoke(RegisterCleanup $register): \Generator
    {
        /** @var \Iterator<int, T> */
        $iterator = ($this->previous)($register);
        $iterator->rewind();

        while ($iterator->valid()) {
            /** @var T */
            $value = $iterator->current();
            yield $value;
            $iterator->next();
        }

        $self = ($this->values)($register);
        $self->rewind();

        while ($self->valid()) {
            /** @var T */
            $value = $self->current();
            yield $value;
            $self->next();
        }
    }
}
