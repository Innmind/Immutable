<?php
declare(strict_types = 1);

namespace Innmind\Immutable\Sequence\Lazy;

use Innmind\Immutable\{
    Sequence\Union\Both,
    Sequence\Union\Left,
    Sequence\Union\Right,
    RegisterCleanup,
};

/**
 * @internal
 * @template T
 * @template S
 * @implements Source<Left<T>|Right<S>|Both<T, S>>
 */
final class Union implements Source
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

                yield Left::of($value);
                $self->next();

                continue;
            }

            /** @var S */
            $otherValue = $other->current();
            yield Both::of($value, $otherValue);
            $self->next();
            $other->next();
        }

        while ($other->valid()) {
            /** @var S */
            $otherValue = $other->current();
            yield Right::of($otherValue);
            $other->next();
        }
    }
}
