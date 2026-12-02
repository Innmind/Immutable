<?php
declare(strict_types = 1);

namespace Innmind\Immutable\Sequence\Lazy;

use Innmind\Immutable\RegisterCleanup;

/**
 * @internal
 * @template T
 * @template S
 * @implements Source<S>
 */
final class Map implements Source
{
    /**
     * @param Source<T> $values
     * @param callable(T): S $function
     */
    public function __construct(
        private Source $values,
        private $function,
    ) {
    }

    #[\Override]
    public function __invoke(RegisterCleanup $register): \Generator
    {
        $iterator = ($this->values)($register);
        $iterator->rewind();

        while ($iterator->valid()) {
            /** @psalm-suppress PossiblyNullArgument */
            yield ($this->function)($iterator->current());
            $iterator->next();
        }
    }

    /**
     * @internal
     * @template A
     * @template B
     * @psalm-pure
     *
     * @param Source<A> $values
     * @param callable(A): B $function
     *
     * @return self<A, B>
     */
    public static function of(
        Source $values,
        callable $function,
    ): self {
        if ($values instanceof self) {
            /** @psalm-suppress ImpurePropertyFetch */
            $previous = $values->function;

            /**
             * @psalm-suppress ImpurePropertyFetch
             * @psalm-suppress MixedArgument
             */
            return new self(
                $values->values,
                static fn($value) => $function($previous($value)),
            );
        }

        return new self($values, $function);
    }
}
