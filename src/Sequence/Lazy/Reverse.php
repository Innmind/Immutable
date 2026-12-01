<?php
declare(strict_types = 1);

namespace Innmind\Immutable\Sequence\Lazy;

use Innmind\Immutable\RegisterCleanup;

/**
 * @internal
 * @template T
 */
final class Reverse
{
    /**
     * @param callable(RegisterCleanup): \Generator<int<0, max>, T> $values
     */
    public function __construct(
        private $values,
    ) {
    }

    /**
     * @return \Generator<T>
     */
    public function __invoke(RegisterCleanup $register): \Generator
    {
        $reversed = [];

        // bypass the registering of cleanup function as we iterate over
        // the whole generator
        $iterator = ($this->values)(RegisterCleanup::noop());
        $iterator->rewind();

        while ($iterator->valid()) {
            /** @var T */
            $value = $iterator->current();
            \array_unshift($reversed, $value);
            $iterator->next();
        }

        foreach ($reversed as $value) {
            yield $value;
        }
    }
}
