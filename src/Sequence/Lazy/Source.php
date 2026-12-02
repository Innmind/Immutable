<?php
declare(strict_types = 1);

namespace Innmind\Immutable\Sequence\Lazy;

use Innmind\Immutable\RegisterCleanup;

/**
 * @internal
 * @template T
 */
interface Source
{
    /**
     * @return \Generator<T>
     */
    public function __invoke(RegisterCleanup $register): \Generator;
}
