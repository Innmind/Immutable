<?php
declare(strict_types = 1);

namespace Innmind\Immutable\Sequence\Lazy;

use Innmind\Immutable\RegisterCleanup;

/**
 * @internal
 * @template T
 * @implements Source<T>
 */
final class Drop implements Source
{
    /**
     * @param Source<T> $values
     * @param int<0, max> $size
     */
    public function __construct(
        private Source $values,
        private int $size,
    ) {
    }

    #[\Override]
    public function __invoke(RegisterCleanup $register): \Generator
    {
        $dropped = 0;
        $iterator = ($this->values)($register);
        $iterator->rewind();

        while ($iterator->valid()) {
            /** @var T */
            $value = $iterator->current();
            $iterator->next();

            if ($dropped < $this->size) {
                ++$dropped;

                continue;
            }

            yield $value;
        }
    }
}
