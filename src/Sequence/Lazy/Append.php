<?php
declare(strict_types = 1);

namespace Innmind\Immutable\Sequence\Lazy;

use Innmind\Immutable\RegisterCleanup;

/**
 * @internal
 * @template T
 * @implements Source<T>
 */
final class Append implements Source
{
    /**
     * @param Source<T> $values
     * @param Open<T> $next
     */
    public function __construct(
        private Source $values,
        private Open $next,
    ) {
    }

    #[\Override]
    public function __invoke(RegisterCleanup $register): \Generator
    {
        $self = ($this->values)($register);
        $self->rewind();

        while ($self->valid()) {
            /** @var T */
            $value = $self->current();
            yield $value;
            $self->next();
        }

        $iterator = ($this->next)($register);
        $iterator->rewind();

        while ($iterator->valid()) {
            /** @var T */
            $value = $iterator->current();
            yield $value;
            $iterator->next();
        }
    }
}
