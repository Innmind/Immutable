<?php
declare(strict_types = 1);

namespace Innmind\Immutable\Sequence\Lazy;

use Innmind\Immutable\RegisterCleanup;

/**
 * @internal
 * @template T
 * @implements Source<T>
 */
final class UserLand implements Source
{
    /**
     * @param callable(RegisterCleanup): \Generator<T> $values
     */
    public function __construct(
        private $values,
    ) {
    }

    #[\Override]
    public function __invoke(RegisterCleanup $register): \Generator
    {
        return ($this->values)($register);
    }
}
