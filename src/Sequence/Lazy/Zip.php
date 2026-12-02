<?php
declare(strict_types = 1);

namespace Innmind\Immutable\Sequence\Lazy;

use Innmind\Immutable\RegisterCleanup;

/**
 * @internal
 * @template T
 * @template S
 * @implements Source<array{T, S}>
 */
final class Zip implements Source
{
    /**
     * @param Source<T> $values
     * @param Open<S> $other
     */
    public function __construct(
        private Source $values,
        private Open $other,
    ) {
    }

    #[\Override]
    public function __invoke(RegisterCleanup $register): \Generator
    {
        $otherRegister = $register->push();
        $self = ($this->values)($register);
        $other = ($this->other)($otherRegister);
        $self->rewind();
        $other->rewind();

        while ($self->valid()) {
            /** @var T */
            $value = $self->current();

            if (!$other->valid()) {
                $register->pop();
                $register->cleanup();

                return;
            }

            /** @var S */
            $otherValue = $other->current();
            yield [$value, $otherValue];
            $self->next();
            $other->next();
        }

        $otherRegister->cleanup();
    }
}
