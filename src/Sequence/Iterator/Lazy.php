<?php
declare(strict_types = 1);

namespace Innmind\Immutable\Sequence\Iterator;

use Innmind\Immutable\{
    Sequence\Lazy\Source,
    RegisterCleanup,
};

/**
 * @internal
 * @template-covariant T
 * @implements \Iterator<T>
 */
final class Lazy implements \Iterator
{
    /**
     * @psalm-mutation-free
     *
     * @param \Generator<T> $inner
     */
    private function __construct(
        private \Generator $inner,
        private RegisterCleanup $register,
    ) {
    }

    /**
     * @internal
     * @template A
     * @psalm-pure
     *
     * @param Source<A> $generator
     *
     * @return self<A>
     */
    public static function of(
        Source $generator,
        RegisterCleanup $register,
    ): self {
        /** @psalm-suppress ImpureMethodCall */
        return new self($generator($register), $register);
    }

    /**
     * @return T
     */
    #[\Override]
    public function current(): mixed
    {
        return $this->inner->current();
    }

    /**
     * @return ?int<0, max>
     */
    #[\Override]
    public function key(): ?int
    {
        /** @psalm-suppress MixedReturnStatement */
        return $this->inner->key();
    }

    #[\Override]
    public function next(): void
    {
        $this->inner->next();
    }

    #[\Override]
    public function valid(): bool
    {
        // Do not call the register cleanup as the user is expected to call a
        // cleanup code at the end of the generator.
        return $this->inner->valid();
    }

    #[\Override]
    public function rewind(): void
    {
        $this->inner->rewind();
    }

    public function cleanup(): void
    {
        $this->register->cleanup();
    }
}
