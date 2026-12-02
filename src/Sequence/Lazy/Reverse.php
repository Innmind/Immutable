<?php
declare(strict_types = 1);

namespace Innmind\Immutable\Sequence\Lazy;

use Innmind\Immutable\RegisterCleanup;

/**
 * @internal
 * @template T
 * @implements Source<T>
 */
final class Reverse implements Source
{
    /**
     * @param Source<T> $values
     */
    public function __construct(
        private Source $values,
    ) {
    }

    #[\Override]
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
