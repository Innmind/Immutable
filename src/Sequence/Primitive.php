<?php
declare(strict_types = 1);

namespace Innmind\Immutable\Sequence;

use Innmind\Immutable\{
    Map,
    Sequence,
    Sequence\Union\Left,
    Sequence\Union\Right,
    Sequence\Union\Both,
    Set,
    Maybe,
    SideEffect,
    Identity,
};

/**
 * @template T
 * @implements Implementation<T>
 * @psalm-immutable
 */
final class Primitive implements Implementation
{
    /**
     * @param list<T> $values
     */
    public function __construct(
        private array $values = [],
    ) {
    }

    /**
     * @param T $element
     *
     * @return self<T>
     */
    #[\Override]
    public function __invoke($element): self
    {
        $values = $this->values;
        $values[] = $element;

        return new self($values);
    }

    #[\Override]
    public function size(): int
    {
        return \count($this->values);
    }

    /**
     * @return Iterator<T>
     */
    #[\Override]
    public function iterator(): Iterator
    {
        return Iterator::primitive($this->values);
    }

    /**
     * @return Maybe<T>
     */
    #[\Override]
    public function get(int $index): Maybe
    {
        if (!$this->has($index)) {
            /** @var Maybe<T> */
            return Maybe::nothing();
        }

        return Maybe::just($this->values[$index]);
    }

    /**
     * @param Implementation<T> $sequence
     *
     * @return self<T>
     */
    #[\Override]
    public function diff(Implementation $sequence): self
    {
        return $this->filter(static function(mixed $value) use ($sequence): bool {
            /** @var T $value */
            return !$sequence->contains($value);
        });
    }

    /**
     * @return self<T>
     */
    #[\Override]
    public function distinct(): self
    {
        /** @var list<T> */
        $unique = [];

        foreach ($this->values as $value) {
            if (!\in_array($value, $unique, true)) {
                $unique[] = $value;
            }
        }

        return new self($unique);
    }

    /**
     * @return self<T>
     */
    #[\Override]
    public function drop(int $size): self
    {
        return new self(\array_slice($this->values, $size));
    }

    /**
     * @return self<T>
     */
    #[\Override]
    public function dropEnd(int $size): self
    {
        return new self(\array_slice($this->values, 0, $this->size() - $size));
    }

    /**
     * @param Implementation<T> $sequence
     */
    #[\Override]
    public function equals(Implementation $sequence): bool
    {
        $other = [];
        $iterator = $sequence->iterator();
        /** @psalm-suppress ImpureMethodCall */
        $iterator->rewind();

        /** @psalm-suppress ImpureMethodCall */
        while ($iterator->valid()) {
            /** @psalm-suppress ImpureMethodCall */
            $other[] = $iterator->current();
            /** @psalm-suppress ImpureMethodCall */
            $iterator->next();
        }

        return $this->values === $other;
    }

    /**
     * @param callable(T): bool $predicate
     *
     * @return self<T>
     */
    #[\Override]
    public function filter(callable $predicate): self
    {
        /** @psalm-suppress ImpureFunctionCall */
        return new self(\array_values(\array_filter(
            $this->values,
            $predicate,
        )));
    }

    /**
     * @param callable(T): void $function
     */
    #[\Override]
    public function foreach(callable $function): SideEffect
    {
        foreach ($this->values as $value) {
            /** @psalm-suppress ImpureFunctionCall */
            $function($value);
        }

        return SideEffect::identity;
    }

    /**
     * @template D
     * @param callable(T): D $discriminator
     *
     * @return Map<D, Sequence<T>>
     */
    #[\Override]
    public function groupBy(callable $discriminator): Map
    {
        /** @var Map<D, Sequence<T>> */
        $groups = Map::of();

        foreach ($this->values as $value) {
            /** @psalm-suppress ImpureFunctionCall */
            $key = $discriminator($value);

            /** @var Sequence<T> */
            $group = $groups->get($key)->match(
                static fn($group) => $group,
                static fn() => Sequence::of(),
            );
            $groups = ($groups)($key, ($group)($value));
        }

        /** @var Map<D, Sequence<T>> */
        return $groups;
    }

    /**
     * @return Maybe<T>
     */
    #[\Override]
    public function first(): Maybe
    {
        return $this->get(0);
    }

    /**
     * @return Maybe<T>
     */
    #[\Override]
    public function last(): Maybe
    {
        $index = $this->size() - 1;

        if ($index === -1) {
            return Maybe::nothing();
        }

        return $this->get($index);
    }

    /**
     * @param T $element
     */
    #[\Override]
    public function contains($element): bool
    {
        return \in_array($element, $this->values, true);
    }

    #[\Override]
    public function indices(): self
    {
        if ($this->empty()) {
            /** @var self<int<0, max>> */
            return new self;
        }

        /** @var self<int<0, max>> */
        return new self(\range(0, $this->size() - 1));
    }

    /**
     * @template S
     *
     * @param callable(T): S $function
     *
     * @return self<S>
     */
    #[\Override]
    public function map(callable $function): self
    {
        /** @psalm-suppress ImpureFunctionCall */
        return new self(\array_map($function, $this->values));
    }

    /**
     * @template S
     * @template C of Sequence<S>|Set<S>
     *
     * @param callable(T): Implementation<C> $map
     *
     * @return Implementation<S>
     */
    #[\Override]
    public function flatMap(callable $map): Implementation
    {
        /**
         * @psalm-suppress MixedArgument
         * @psalm-suppress InvalidArgument
         * @psalm-suppress ImpureFunctionCall
         * @var Implementation<S>
         */
        return $this->reduce(
            new self,
            static fn(self $carry, $value) => $carry->append($map($value)),
        );
    }

    /**
     * @template S
     *
     * @param callable(Implementation<T>): Sequence<S> $map
     *
     * @return Sequence<S>
     */
    #[\Override]
    public function via(callable $map): Sequence
    {
        /** @psalm-suppress ImpureFunctionCall */
        return $map($this);
    }

    /**
     * @param T $element
     *
     * @return self<T>
     */
    #[\Override]
    public function pad(int $size, $element): self
    {
        return new self(\array_pad($this->values, $size, $element));
    }

    /**
     * @param callable(T): bool $predicate
     *
     * @return array{Sequence<T>, Sequence<T>}
     */
    #[\Override]
    public function partition(callable $predicate): array
    {
        /** @var list<T> */
        $truthy = [];
        /** @var list<T> */
        $falsy = [];

        foreach ($this->values as $value) {
            /** @psalm-suppress ImpureFunctionCall */
            if ($predicate($value) === true) {
                $truthy[] = $value;
            } else {
                $falsy[] = $value;
            }
        }

        return [
            Sequence::of(...$truthy),
            Sequence::of(...$falsy),
        ];
    }

    /**
     * @return self<T>
     */
    #[\Override]
    public function slice(int $from, int $until): self
    {
        return new self(\array_slice(
            $this->values,
            $from,
            $until - $from,
        ));
    }

    /**
     * @return self<T>
     */
    #[\Override]
    public function take(int $size): self
    {
        return $this->slice(0, $size);
    }

    /**
     * @return self<T>
     */
    #[\Override]
    public function takeEnd(int $size): self
    {
        return $this->slice(
            \max(0, $this->size() - $size),
            $this->size(),
        );
    }

    /**
     * @param Implementation<T> $sequence
     *
     * @return self<T>
     */
    #[\Override]
    public function append(Implementation $sequence): self
    {
        $other = [];
        $iterator = $sequence->iterator();
        /** @psalm-suppress ImpureMethodCall */
        $iterator->rewind();

        /** @psalm-suppress ImpureMethodCall */
        while ($iterator->valid()) {
            /** @psalm-suppress ImpureMethodCall */
            $other[] = $iterator->current();
            /** @psalm-suppress ImpureMethodCall */
            $iterator->next();
        }

        return new self(\array_merge($this->values, $other));
    }

    /**
     * @param Implementation<T> $sequence
     *
     * @return self<T>
     */
    #[\Override]
    public function prepend(Implementation $sequence): self
    {
        $other = [];
        $iterator = $sequence->iterator();
        /** @psalm-suppress ImpureMethodCall */
        $iterator->rewind();

        /** @psalm-suppress ImpureMethodCall */
        while ($iterator->valid()) {
            /** @psalm-suppress ImpureMethodCall */
            $other[] = $iterator->current();
            /** @psalm-suppress ImpureMethodCall */
            $iterator->next();
        }

        return new self(\array_merge($other, $this->values));
    }

    /**
     * @param Implementation<T> $sequence
     *
     * @return self<T>
     */
    #[\Override]
    public function intersect(Implementation $sequence): self
    {
        return $this->filter(static function(mixed $value) use ($sequence): bool {
            /** @var T $value */
            return $sequence->contains($value);
        });
    }

    /**
     * @param callable(T, T): int $function
     *
     * @return self<T>
     */
    #[\Override]
    public function sort(callable $function): self
    {
        $values = $this->values;
        /**
         * @psalm-suppress InaccessibleProperty
         * @psalm-suppress ImpureFunctionCall
         */
        \usort($values, $function);

        return new self($values);
    }

    /**
     * @template I
     * @template R
     *
     * @param I $carry
     * @param callable(I|R, T): R $reducer
     *
     * @return I|R
     */
    #[\Override]
    public function reduce($carry, callable $reducer)
    {
        /**
         * @psalm-suppress ImpureFunctionCall
         * @var R
         */
        return \array_reduce($this->values, $reducer, $carry);
    }

    /**
     * @template I
     *
     * @param I $carry
     * @param callable(I, T, Sink\Continuation<I>): Sink\Continuation<I> $reducer
     *
     * @return I
     */
    #[\Override]
    public function sink($carry, callable $reducer): mixed
    {
        $continuation = Sink\Continuation::of($carry);

        foreach ($this->values as $value) {
            /** @psalm-suppress ImpureFunctionCall */
            $continuation = $reducer($carry, $value, $continuation);
            $carry = $continuation->unwrap();

            if (!$continuation->shouldContinue()) {
                break;
            }
        }

        return $continuation->unwrap();
    }

    /**
     * @return self<T>
     */
    #[\Override]
    public function clear(): Implementation
    {
        return new self;
    }

    /**
     * @return self<T>
     */
    #[\Override]
    public function reverse(): self
    {
        return new self(\array_reverse($this->values));
    }

    #[\Override]
    public function empty(): bool
    {
        return !$this->has(0);
    }

    #[\Override]
    public function toIdentity(): Identity
    {
        /** @var Identity<Implementation<T>> */
        return Identity::of($this);
    }

    /**
     * @return Set<T>
     */
    #[\Override]
    public function toSet(): Set
    {
        return Set::of(...$this->values);
    }

    #[\Override]
    public function find(callable $predicate): Maybe
    {
        foreach ($this->values as $value) {
            /** @psalm-suppress ImpureFunctionCall */
            if ($predicate($value) === true) {
                return Maybe::just($value);
            }
        }

        /** @var Maybe<T> */
        return Maybe::nothing();
    }

    #[\Override]
    public function match(callable $wrap, callable $match, callable $empty)
    {
        /** @psalm-suppress MixedArgument */
        return $this
            ->first()
            ->match(
                fn($first) => $match($first, $wrap($this->drop(1))),
                $empty,
            );
    }

    /**
     * @template S
     *
     * @param Implementation<S> $sequence
     *
     * @return Implementation<array{T, S}>
     */
    #[\Override]
    public function zip(Implementation $sequence): Implementation
    {
        /** @var list<array{T, S}> */
        $values = [];
        $other = $sequence->iterator();
        /** @psalm-suppress ImpureMethodCall */
        $other->rewind();

        foreach ($this->values as $value) {
            /** @psalm-suppress ImpureMethodCall */
            if (!$other->valid()) {
                break;
            }

            /** @psalm-suppress ImpureMethodCall */
            $values[] = [$value, $other->current()];
            /** @psalm-suppress ImpureMethodCall */
            $other->next();
        }

        /** @psalm-suppress ImpureMethodCall */
        if ($other->valid()) {
            /** @psalm-suppress ImpureMethodCall */
            $other->cleanup();
        }

        /** @var Implementation<array{T, S}> */
        return new self($values);
    }

    /**
     * @template S
     *
     * @param Implementation<S> $sequence
     *
     * @return self<Left<T>|Right<S>|Both<T, S>>
     */
    #[\Override]
    public function union(Implementation $sequence): self
    {
        /** @var list<Left<T>|Right<S>|Both<T, S>> */
        $values = [];
        $other = $sequence->iterator();
        /** @psalm-suppress ImpureMethodCall */
        $other->rewind();

        foreach ($this->values as $value) {
            /** @psalm-suppress ImpureMethodCall */
            if (!$other->valid()) {
                $values[] = Left::of($value);

                continue;
            }

            /** @psalm-suppress ImpureMethodCall */
            $values[] = Both::of($value, $other->current());
            /** @psalm-suppress ImpureMethodCall */
            $other->next();
        }

        /** @psalm-suppress ImpureMethodCall */
        while ($other->valid()) {
            /** @psalm-suppress ImpureMethodCall */
            $values[] = Right::of($other->current());
            /** @psalm-suppress ImpureMethodCall */
            $other->next();
        }

        return new self($values);
    }

    /**
     * @template R
     * @param R $carry
     * @param callable(R, T): R $assert
     *
     * @return self<T>
     */
    #[\Override]
    public function safeguard($carry, callable $assert): self
    {
        (void) $this->reduce($carry, $assert);

        return $this;
    }

    /**
     * @template A
     *
     * @param callable(T|A, T): Implementation<A> $map
     *
     * @return self<T|A>
     */
    #[\Override]
    public function aggregate(callable $map): self
    {
        $aggregate = new Aggregate($this->iterator());
        /** @psalm-suppress MixedArgument */
        $values = $aggregate(static fn($a, $b) => $map($a, $b)->iterator());
        /** @psalm-suppress ImpureMethodCall */
        $values->rewind();
        $aggregated = [];

        /** @psalm-suppress ImpureMethodCall */
        while ($values->valid()) {
            /**
             * @psalm-suppress ImpureMethodCall
             * @var T
             */
            $value = $values->current();
            $aggregated[] = $value;
            /** @psalm-suppress ImpureMethodCall */
            $values->next();
        }

        return new self($aggregated);
    }

    /**
     * @return self<T>
     */
    #[\Override]
    public function memoize(): self
    {
        return $this;
    }

    /**
     * @param callable(T): bool $condition
     *
     * @return self<T>
     */
    #[\Override]
    public function dropWhile(callable $condition): self
    {
        $values = [];
        $iterator = $this->iterator();
        /** @psalm-suppress ImpureMethodCall */
        $iterator->rewind();

        /** @psalm-suppress ImpureMethodCall */
        while ($iterator->valid()) {
            /**
             * @psalm-suppress ImpureMethodCall
             * @psalm-suppress ImpureFunctionCall
             * @psalm-suppress PossiblyNullArgument
             */
            if (!$condition($iterator->current())) {
                /** @psalm-suppress ImpureMethodCall */
                $values[] = $iterator->current();
                /** @psalm-suppress ImpureMethodCall */
                $iterator->next();

                break;
            }

            /** @psalm-suppress ImpureMethodCall */
            $iterator->next();
        }

        /** @psalm-suppress ImpureMethodCall */
        while ($iterator->valid()) {
            /** @psalm-suppress ImpureMethodCall */
            $values[] = $iterator->current();
            /** @psalm-suppress ImpureMethodCall */
            $iterator->next();
        }

        return new self($values);
    }

    /**
     * @param callable(T): bool $condition
     *
     * @return self<T>
     */
    #[\Override]
    public function takeWhile(callable $condition): self
    {
        $values = [];

        foreach ($this->values as $current) {
            /** @psalm-suppress ImpureFunctionCall */
            if (!$condition($current)) {
                break;
            }

            $values[] = $current;
        }

        return new self($values);
    }

    #[\Override]
    public function toList(): array
    {
        return $this->values;
    }

    private function has(int $index): bool
    {
        return \array_key_exists($index, $this->values);
    }
}
