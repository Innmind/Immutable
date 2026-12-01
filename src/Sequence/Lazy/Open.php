<?php
declare(strict_types = 1);

namespace Innmind\Immutable\Sequence\Lazy;

use Innmind\Immutable\{
    Sequence\Implementation,
    Sequence\Iterator,
    RegisterCleanup,
};

/**
 * @internal
 * @template T
 */
final class Open
{
    /**
     * @param Implementation<T>|(\Closure(RegisterCleanup): \Generator<T>) $values
     */
    public function __construct(
        private Implementation|\Closure $values,
    ) {
    }

    /**
     * @return Iterator<T>
     */
    public function __invoke(RegisterCleanup $register): Iterator
    {
        if ($this->values instanceof Implementation) {
            $iterator = $this->values->iterator();
            /** @psalm-suppress ImpureMethodCall */
            $register(static fn() => $iterator->cleanup());

            return $iterator;
        }

        /** @psalm-suppress MixedArgumentTypeCoercion */
        return Iterator::lazy($this->values, $register);
    }
}
