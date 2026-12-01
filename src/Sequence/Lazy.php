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
    RegisterCleanup,
    Identity,
};

/**
 * @template T
 * @implements Implementation<T>
 * @psalm-immutable
 */
final class Lazy implements Implementation
{
    /** @var callable(RegisterCleanup): \Generator<int<0, max>, T> */
    private $values;

    /**
     * @param callable(RegisterCleanup): \Generator<T> $generator
     */
    public function __construct(callable $generator)
    {
        /** @var \Closure(RegisterCleanup): \Generator<int<0, max>, T> */
        $this->values = $generator;
    }

    /**
     * @param T $element
     *
     * @return Implementation<T>
     */
    #[\Override]
    public function __invoke($element): Implementation
    {
        return new self(new Lazy\Add($this->values, $element));
    }

    #[\Override]
    public function size(): int
    {
        $size = 0;
        $iterator = $this->iterator();

        /** @psalm-suppress ImpureMethodCall */
        while ($iterator->valid()) {
            ++$size;
            /** @psalm-suppress ImpureMethodCall */
            $iterator->next();
        }

        return $size;
    }

    /**
     * @return Iterator<T>
     */
    #[\Override]
    public function iterator(): Iterator
    {
        // when accessing the iterator from the outside we cannot know when it
        // will be stopped being iterated over so we can't have a way to notify
        // the generator to cleanup its ressources, so we pass an empty function
        // that does nothing
        return Iterator::lazy(
            \Closure::fromCallable($this->values),
            RegisterCleanup::noop(),
        );
    }

    /**
     * @return Maybe<T>
     */
    #[\Override]
    public function get(int $index): Maybe
    {
        $values = $this->values;

        return Maybe::defer(static function() use ($values, $index) {
            $iteration = 0;
            $register = RegisterCleanup::noop();
            $iterator = $values($register);

            while ($iterator->valid()) {
                /** @var T */
                $value = $iterator->current();

                if ($index === $iteration) {
                    $register->cleanup();

                    return Maybe::just($value);
                }

                ++$iteration;
                $iterator->next();
            }

            /** @var Maybe<T> */
            return Maybe::nothing();
        });
    }

    /**
     * @param Implementation<T> $sequence
     *
     * @return Implementation<T>
     */
    #[\Override]
    public function diff(Implementation $sequence): Implementation
    {
        return $this->filter(static function(mixed $value) use ($sequence): bool {
            /** @var T $value */
            return !$sequence->contains($value);
        });
    }

    /**
     * @return Implementation<T>
     */
    #[\Override]
    public function distinct(): Implementation
    {
        return new self(new Lazy\Distinct($this->values));
    }

    /**
     * @return Implementation<T>
     */
    #[\Override]
    public function drop(int $size): Implementation
    {
        return new self(new Lazy\Drop($this->values, $size));
    }

    /**
     * @param int<0, max> $size
     *
     * @return Implementation<T>
     */
    #[\Override]
    public function dropEnd(int $size): Implementation
    {
        return new self(new Lazy\DropEnd($this->values, $size));
    }

    /**
     * @param Implementation<T> $sequence
     */
    #[\Override]
    public function equals(Implementation $sequence): bool
    {
        return $this->memoize()->equals($sequence);
    }

    /**
     * @param callable(T): bool $predicate
     *
     * @return Implementation<T>
     */
    #[\Override]
    public function filter(callable $predicate): Implementation
    {
        return new self(new Lazy\Filter($this->values, $predicate));
    }

    /**
     * @param callable(T): void $function
     */
    #[\Override]
    public function foreach(callable $function): SideEffect
    {
        $iterator = $this->iterator();
        /** @psalm-suppress ImpureMethodCall */
        $iterator->rewind();

        /** @psalm-suppress ImpureMethodCall */
        while ($iterator->valid()) {
            /**
             * @psalm-suppress ImpureFunctionCall
             * @psalm-suppress ImpureMethodCall
             * @psalm-suppress PossiblyNullArgument
             */
            $function($iterator->current());
            /** @psalm-suppress ImpureMethodCall */
            $iterator->next();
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
        return $this->memoize()->groupBy($discriminator);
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
        $values = $this->values;

        return Maybe::defer(static function() use ($values) {
            $loaded = false;
            // No-op as we iterate over the whole iterator so the default
            // cleanup defined in the callable will be called.
            $register = RegisterCleanup::noop();
            $iterator = $values($register);
            $iterator->rewind();

            while ($iterator->valid()) {
                $value = $iterator->current();
                $loaded = true;
                $iterator->next();
            }

            if (!$loaded) {
                /** @var Maybe<T> */
                return Maybe::nothing();
            }

            /**
             * @psalm-suppress PossiblyUndefinedVariable
             * @var Maybe<T>
             */
            return Maybe::just($value);
        });
    }

    /**
     * @param T $element
     */
    #[\Override]
    public function contains($element): bool
    {
        $register = RegisterCleanup::noop();
        /** @psalm-suppress ImpureFunctionCall */
        $iterator = ($this->values)($register);
        /** @psalm-suppress ImpureMethodCall */
        $iterator->rewind();

        /** @psalm-suppress ImpureMethodCall */
        while ($iterator->valid()) {
            /** @psalm-suppress ImpureMethodCall */
            if ($iterator->current() === $element) {
                /** @psalm-suppress ImpureMethodCall */
                $register->cleanup();

                return true;
            }

            /** @psalm-suppress ImpureMethodCall */
            $iterator->next();
        }

        return false;
    }

    /**
     * Return the list of indices
     *
     * @return Implementation<int<0, max>>
     */
    #[\Override]
    public function indices(): Implementation
    {
        return new self(new Lazy\Indices($this->values));
    }

    /**
     * @template S
     *
     * @param callable(T): S $function
     *
     * @return Implementation<S>
     */
    #[\Override]
    public function map(callable $function): Implementation
    {
        return new self(new Lazy\Map($this->values, $function));
    }

    /**
     * @template S
     *
     * @param callable(T): Implementation<S> $map
     *
     * @return self<S>
     */
    #[\Override]
    public function flatMap(callable $map): self
    {
        return new self(new Lazy\FlatMap(
            $this->values,
            static fn($value) => /** @var T $value */ self::open($map($value)),
        ));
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
        $self = $this;

        return Sequence::lazy(static function() use ($self, $map) {
            yield $map($self);
        })->flatMap(static fn($sequence) => $sequence);
    }

    /**
     * @param T $element
     *
     * @return Implementation<T>
     */
    #[\Override]
    public function pad(int $size, $element): Implementation
    {
        return new self(new Lazy\Pad($this->values, $size, $element));
    }

    /**
     * @param callable(T): bool $predicate
     *
     * @return array{Sequence<T>, Sequence<T>}
     */
    #[\Override]
    public function partition(callable $predicate): array
    {
        /** @var array{Sequence<T>, Sequence<T>} */
        return $this->memoize()->partition($predicate);
    }

    /**
     * @return Implementation<T>
     */
    #[\Override]
    public function slice(int $from, int $until): Implementation
    {
        /** @psalm-suppress ArgumentTypeCoercion */
        return $this
            ->drop($from)
            ->take($until - $from);
    }

    /**
     * @return Implementation<T>
     */
    #[\Override]
    public function take(int $size): Implementation
    {
        return new self(new Lazy\Take($this->values, $size));
    }

    /**
     * @param int<0, max> $size
     *
     * @return Implementation<T>
     */
    #[\Override]
    public function takeEnd(int $size): Implementation
    {
        return new self(new Lazy\TakeEnd($this->values, $size));
    }

    /**
     * @param Implementation<T> $sequence
     *
     * @return Implementation<T>
     */
    #[\Override]
    public function append(Implementation $sequence): Implementation
    {
        return new self(new Lazy\Append($this->values, self::open($sequence)));
    }

    /**
     * @param Implementation<T> $sequence
     *
     * @return Implementation<T>
     */
    #[\Override]
    public function prepend(Implementation $sequence): Implementation
    {
        return new self(new Lazy\Prepend($this->values, self::open($sequence)));
    }

    /**
     * @param Implementation<T> $sequence
     *
     * @return Implementation<T>
     */
    #[\Override]
    public function intersect(Implementation $sequence): Implementation
    {
        return $this->filter(static function(mixed $value) use ($sequence): bool {
            /** @var T $value */
            return $sequence->contains($value);
        });
    }

    /**
     * @param callable(T, T): int $function
     *
     * @return Implementation<T>
     */
    #[\Override]
    public function sort(callable $function): Implementation
    {
        return new self(new Lazy\Sort($this->values, $function));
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
        $iterator = $this->iterator();
        /** @psalm-suppress ImpureMethodCall */
        $iterator->rewind();

        /** @psalm-suppress ImpureMethodCall */
        while ($iterator->valid()) {
            /**
             * @psalm-suppress ImpureFunctionCall
             * @psalm-suppress ImpureMethodCall
             * @psalm-suppress PossiblyNullArgument
             */
            $carry = $reducer($carry, $iterator->current());
            /** @psalm-suppress ImpureMethodCall */
            $iterator->next();
        }

        return $carry;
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
        $register = RegisterCleanup::noop();
        /** @psalm-suppress ImpureFunctionCall */
        $iterator = ($this->values)($register);
        /** @psalm-suppress ImpureMethodCall */
        $iterator->rewind();

        /** @psalm-suppress ImpureMethodCall */
        while ($iterator->valid()) {
            /**
             * @psalm-suppress ImpureFunctionCall
             * @psalm-suppress PossiblyNullArgument
             */
            $continuation = $reducer(
                $carry,
                $iterator->current(),
                $continuation,
            );
            $carry = $continuation->unwrap();

            if (!$continuation->shouldContinue()) {
                /** @psalm-suppress ImpureMethodCall */
                $register->cleanup();

                break;
            }

            $iterator->next();
        }

        return $continuation->unwrap();
    }

    /**
     * @return Implementation<T>
     */
    #[\Override]
    public function clear(): Implementation
    {
        return new Primitive;
    }

    /**
     * @return Implementation<T>
     */
    #[\Override]
    public function reverse(): Implementation
    {
        return new self(new Lazy\Reverse($this->values));
    }

    #[\Override]
    public function empty(): bool
    {
        /** @psalm-suppress ImpureMethodCall */
        return !$this->iterator()->valid();
    }

    #[\Override]
    public function toIdentity(): Identity
    {
        /** @var Identity<Implementation<T>> */
        return Identity::lazy(fn() => $this);
    }

    /**
     * @return Set<T>
     */
    #[\Override]
    public function toSet(): Set
    {
        return Set::lazy($this->values);
    }

    #[\Override]
    public function find(callable $predicate): Maybe
    {
        $values = $this->values;

        return Maybe::defer(static function() use ($values, $predicate) {
            $register = RegisterCleanup::noop();
            $iterator = $values($register);
            $iterator->rewind();

            while ($iterator->valid()) {
                /** @var T */
                $value = $iterator->current();

                /** @psalm-suppress ImpureFunctionCall */
                if ($predicate($value) === true) {
                    $register->cleanup();

                    return Maybe::just($value);
                }

                $iterator->next();
            }

            /** @var Maybe<T> */
            return Maybe::nothing();
        });
    }

    #[\Override]
    public function match(callable $wrap, callable $match, callable $empty)
    {
        /** @psalm-suppress ImpureFunctionCall */
        $generator = ($this->values)(RegisterCleanup::noop());

        return (new Defer($generator))->match($wrap, $match, $empty);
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
        return new self(new Lazy\Zip($this->values, self::open($sequence)));
    }

    /**
     * @template S
     *
     * @param Implementation<S> $sequence
     *
     * @return Implementation<Left<T>|Right<S>|Both<T, S>>
     */
    #[\Override]
    public function union(Implementation $sequence): Implementation
    {
        return new self(new Lazy\Union($this->values, self::open($sequence)));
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
        return new self(new Lazy\Safeguard($this->values, $carry, $assert));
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
        return new self(new Lazy\Aggregate(
            $this->values,
            static fn($a, $b) => /**
                 * @var T|A $a
                 * @var T $b
                 */
                self::open($map($a, $b)),
        ));
    }

    /**
     * @return Primitive<T>
     */
    #[\Override]
    public function memoize(): Primitive
    {
        $values = [];
        $iterator = $this->iterator();
        /** @psalm-suppress ImpureMethodCall */
        $iterator->rewind();

        /** @psalm-suppress ImpureMethodCall */
        while ($iterator->valid()) {
            /** @psalm-suppress ImpureMethodCall */
            $values[] = $iterator->current();
            /** @psalm-suppress ImpureMethodCall */
            $iterator->next();
        }

        return new Primitive($values);
    }

    /**
     * @param callable(T): bool $condition
     *
     * @return self<T>
     */
    #[\Override]
    public function dropWhile(callable $condition): self
    {
        return new self(new Lazy\DropWhile($this->values, $condition));
    }

    /**
     * @param callable(T): bool $condition
     *
     * @return self<T>
     */
    #[\Override]
    public function takeWhile(callable $condition): self
    {
        return new self(new Lazy\TakeWhile($this->values, $condition));
    }

    #[\Override]
    public function toList(): array
    {
        $values = [];
        $iterator = $this->iterator();
        /** @psalm-suppress ImpureMethodCall */
        $iterator->rewind();

        /** @psalm-suppress ImpureMethodCall */
        while ($iterator->valid()) {
            /** @psalm-suppress ImpureMethodCall */
            $values[] = $iterator->current();
            /** @psalm-suppress ImpureMethodCall */
            $iterator->next();
        }

        return $values;
    }

    /**
     * @template A
     *
     * @param Implementation<A> $sequence
     *
     * @return Lazy\Open<A>
     */
    private static function open(
        Implementation $sequence,
    ): Lazy\Open {
        if ($sequence instanceof self) {
            return new Lazy\Open(\Closure::fromCallable($sequence->values));
        }

        return new Lazy\Open($sequence);
    }
}
