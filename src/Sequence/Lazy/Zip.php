<?php
declare(strict_types = 1);

namespace Innmind\Immutable\Sequence\Lazy;

use Innmind\Immutable\RegisterCleanup;

/**
 * @internal
 * @template T
 * @template S
 */
final class Zip
{
    /**
     * @param callable(RegisterCleanup): \Generator<int<0, max>, T> $values
     * @param Open<S> $other
     */
    public function __construct(
        private $values,
        private Open $other,
    ) {
    }

    /**
     * @return \Generator<array{T, S}>
     */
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
