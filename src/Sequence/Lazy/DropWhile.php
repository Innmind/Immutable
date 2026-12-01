<?php
declare(strict_types = 1);

namespace Innmind\Immutable\Sequence\Lazy;

use Innmind\Immutable\RegisterCleanup;

/**
 * @internal
 * @template T
 */
final class DropWhile
{
    /**
     * @param callable(RegisterCleanup): \Generator<int<0, max>, T> $values
     * @param callable(T): bool $condition
     */
    public function __construct(
        private $values,
        private $condition,
    ) {
    }

    /**
     * @return \Generator<T>
     */
    public function __invoke(RegisterCleanup $register): \Generator
    {
        /** @psalm-suppress ImpureFunctionCall */
        $generator = ($this->values)($register);
        $generator->rewind();

        /** @psalm-suppress ImpureMethodCall */
        while ($generator->valid()) {
            /**
                * @psalm-suppress ImpureMethodCall
                * @psalm-suppress ImpureFunctionCall
                * @psalm-suppress PossiblyNullArgument
                */
            if (!($this->condition)($generator->current())) {
                /**
                 * @psalm-suppress ImpureMethodCall
                 * @var T
                 */
                $value = $generator->current();
                yield $value;
                /** @psalm-suppress ImpureMethodCall */
                $generator->next();

                break;
            }

            /** @psalm-suppress ImpureMethodCall */
            $generator->next();
        }

        /** @psalm-suppress ImpureMethodCall */
        while ($generator->valid()) {
            /**
             * @psalm-suppress ImpureMethodCall
             * @var T
             */
            $value = $generator->current();
            yield $value;
            /** @psalm-suppress ImpureMethodCall */
            $generator->next();
        }
    }
}
