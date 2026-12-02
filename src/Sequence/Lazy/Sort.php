<?php
declare(strict_types = 1);

namespace Innmind\Immutable\Sequence\Lazy;

use Innmind\Immutable\RegisterCleanup;

/**
 * @internal
 * @template T
 * @implements Source<T>
 */
final class Sort implements Source
{
    /**
     * @param Source<T> $values
     * @param callable(T, T): int $function
     */
    public function __construct(
        private Source $values,
        private $function,
    ) {
    }

    #[\Override]
    public function __invoke(RegisterCleanup $register): \Generator
    {
        $loaded = [];

        // bypass the registering of cleanup function as we iterate over
        // the whole generator
        $iterator = ($this->values)(RegisterCleanup::noop());
        $iterator->rewind();

        while ($iterator->valid()) {
            /** @var T */
            $value = $iterator->current();
            $loaded[] = $value;
            $iterator->next();
        }

        \usort($loaded, $this->function);

        foreach ($loaded as $value) {
            yield $value;
        }
    }
}
