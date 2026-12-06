<?php

namespace Kestrel\Support;

use ArrayAccess;
use Countable;
use IteratorAggregate;
use JsonSerializable;

/**
 * VSL: Collection — a fluent wrapper around arrays.
 * 
 *   $users = collect($users)
 *       ->where('active', true)
 *       ->sortBy('name')
 *       ->map(fn($u) => $u['email']);
 * 
 * Design rules: Short, Predictable, Platform-neutral, Discoverable.
 */
class Collection implements ArrayAccess, Countable, IteratorAggregate, JsonSerializable
{
    private array $items;

    public function __construct(array $items = [])
    {
        $this->items = $items;
    }

    /**
     * Create a collection from an array (or another collection).
     */
    public static function make(mixed $items = []): self
    {
        if ($items instanceof self) {
            return new self($items->all());
        }
        return new self((array)$items);
    }

    /**
     * All items as a plain array.
     */
    public function all(): array
    {
        return $this->items;
    }

    /**
     * Get the underlying array (alias of all()).
     */
    public function toArray(): array
    {
        return $this->items;
    }

    /**
     * Count of items.
     */
    public function count(): int
    {
        return count($this->items);
    }

    public function isEmpty(): bool
    {
        return $this->items === [];
    }

    public function isNotEmpty(): bool
    {
        return !$this->isEmpty();
    }

    /**
     * Map every item through a callback.
     */
    public function map(callable $callback): self
    {
        return new self(array_map($callback, $this->items));
    }

    /**
     * Filter items (keeps keys as-is).
     */
    public function filter(callable $callback = null): self
    {
        if ($callback === null) {
            return new self(array_filter($this->items));
        }
        return new self(array_filter($this->items, $callback, ARRAY_FILTER_USE_BOTH));
    }

    /**
     * Filter items by key/value.
     * 
     *   ->where('active', true)
     *   ->where('age', '>', 18)
     */
    public function where(string $key, mixed $operator = null, mixed $value = null): self
    {
        if (func_num_args() === 2) {
            $value = $operator;
            $operator = '=';
        }

        return $this->filter(function ($item) use ($key, $operator, $value) {
            $actual = is_array($item) ? ($item[$key] ?? null) : ($item->{$key} ?? null);
            return match ($operator) {
                '='  => $actual == $value,
                '==' => $actual == $value,
                '==='=> $actual === $value,
                '!=' => $actual != $value,
                '>'  => $actual > $value,
                '>=' => $actual >= $value,
                '<'  => $actual < $value,
                '<=' => $actual <= $value,
                default => false,
            };
        });
    }

    /**
     * Get the first item matching a key/value.
     */
    public function firstWhere(string $key, mixed $value): mixed
    {
        foreach ($this->items as $item) {
            $actual = is_array($item) ? ($item[$key] ?? null) : ($item->{$key} ?? null);
            if ($actual == $value) {
                return $item;
            }
        }
        return null;
    }

    /**
     * First item (optionally matching a callback).
     */
    public function first(callable $callback = null, mixed $default = null): mixed
    {
        foreach ($this->items as $item) {
            if ($callback === null || $callback($item)) {
                return $item;
            }
        }
        return $default;
    }

    /**
     * Last item.
     */
    public function last(callable $callback = null, mixed $default = null): mixed
    {
        return $this->reverse()->first($callback, $default);
    }

    /**
     * Pluck a key from every item.
     */
    public function pluck(string $key): self
    {
        $result = [];
        foreach ($this->items as $item) {
            $result[] = is_array($item) ? ($item[$key] ?? null) : ($item->{$key} ?? null);
        }
        return new self($result);
    }

    /**
     * Sort using a callback.
     */
    public function sort(callable $callback = null): self
    {
        $items = $this->items;
        if ($callback === null) {
            sort($items);
        } else {
            usort($items, $callback);
        }
        return new self($items);
    }

    /**
     * Sort by a key in asc/desc direction.
     */
    public function sortBy(string $key, string $direction = 'asc'): self
    {
        $items = $this->items;
        usort($items, function ($a, $b) use ($key, $direction) {
            $va = is_array($a) ? ($a[$key] ?? null) : ($a->{$key} ?? null);
            $vb = is_array($b) ? ($b[$key] ?? null) : ($b->{$key} ?? null);
            $cmp = $va <=> $vb;
            return $direction === 'desc' ? -$cmp : $cmp;
        });
        return new self($items);
    }

    /**
     * Reverse the collection.
     */
    public function reverse(): self
    {
        return new self(array_reverse($this->items));
    }

    /**
     * Deduplicate (optionally by a key).
     */
    public function unique(string $key = null): self
    {
        $seen = [];
        $result = [];
        foreach ($this->items as $item) {
            $v = $key === null ? $item : (is_array($item) ? ($item[$key] ?? null) : ($item->{$key} ?? null));
            $hash = is_scalar($v) ? (string)$v : serialize($v);
            if (!isset($seen[$hash])) {
                $seen[$hash] = true;
                $result[] = $item;
            }
        }
        return new self($result);
    }

    /**
     * Run a callback for each item (returns the collection).
     */
    public function each(callable $callback): self
    {
        foreach ($this->items as $item) {
            $callback($item);
        }
        return $this;
    }

    /**
     * Reduce the collection to a single value.
     */
    public function reduce(callable $callback, mixed $initial = null): mixed
    {
        return array_reduce($this->items, $callback, $initial);
    }

    /**
     * Sum of all values (or a key).
     */
    public function sum(string $key = null): int|float
    {
        $sum = 0;
        foreach ($this->items as $item) {
            $sum += $key === null ? $item : (is_array($item) ? ($item[$key] ?? 0) : ($item->{$key} ?? 0));
        }
        return $sum;
    }

    /**
     * Average of all values (or a key).
     */
    public function avg(string $key = null): float
    {
        $count = $this->count();
        return $count === 0 ? 0.0 : $this->sum($key) / $count;
    }

    /**
     * Minimum value (or key).
     */
    public function min(string $key = null): mixed
    {
        return $this->reduce(function ($carry, $item) use ($key) {
            $v = $key === null ? $item : (is_array($item) ? ($item[$key] ?? null) : ($item->{$key} ?? null));
            return $carry === null ? $v : min($carry, $v);
        });
    }

    /**
     * Maximum value (or key).
     */
    public function max(string $key = null): mixed
    {
        return $this->reduce(function ($carry, $item) use ($key) {
            $v = $key === null ? $item : (is_array($item) ? ($item[$key] ?? null) : ($item->{$key} ?? null));
            return $carry === null ? $v : max($carry, $v);
        });
    }

    /**
     * Get the keys.
     */
    public function keys(): self
    {
        return new self(array_keys($this->items));
    }

    /**
     * Get the values (re-indexed).
     */
    public function values(): self
    {
        return new self(array_values($this->items));
    }

    /**
     * Check whether the collection contains a value (or key/value pair).
     */
    public function contains(mixed $key, mixed $value = null): bool
    {
        if (func_num_args() === 1) {
            return in_array($key, $this->items, true);
        }
        return $this->firstWhere((string)$key, $value) !== null;
    }

    /**
     * Push a value onto the end.
     */
    public function push(mixed $value): self
    {
        $this->items[] = $value;
        return $this;
    }

    /**
     * Prepend a value.
     */
    public function prepend(mixed $value): self
    {
        array_unshift($this->items, $value);
        return $this;
    }

    /**
     * Pop the last value.
     */
    public function pop(): mixed
    {
        return array_pop($this->items);
    }

    /**
     * Shift the first value.
     */
    public function shift(): mixed
    {
        return array_shift($this->items);
    }

    /**
     * Take the first n items.
     */
    public function take(int $n): self
    {
        return new self(array_slice($this->items, 0, $n));
    }

    /**
     * Skip the first n items.
     */
    public function skip(int $n): self
    {
        return new self(array_slice($this->items, $n));
    }

    /**
     * Merge another array/collection.
     */
    public function merge(mixed $items): self
    {
        $other = $items instanceof self ? $items->all() : (array)$items;
        return new self(array_merge($this->items, $other));
    }

    /**
     * Join items into a string.
     */
    public function implode(string $glue = ',', string $key = null): string
    {
        if ($key !== null) {
            return implode($glue, $this->pluck($key)->all());
        }
        return implode($glue, $this->items);
    }

    /**
     * Get a value by key (associative collections).
     */
    public function get(mixed $key, mixed $default = null): mixed
    {
        return $this->items[$key] ?? $default;
    }

    /**
     * Set a value by key.
     */
    public function put(mixed $key, mixed $value): self
    {
        $this->items[$key] = $value;
        return $this;
    }

    /**
     * Whether a key exists.
     */
    public function has(mixed $key): bool
    {
        return array_key_exists($key, $this->items);
    }

    /**
     * Forget a key.
     */
    public function forget(mixed $key): self
    {
        unset($this->items[$key]);
        return $this;
    }

    /**
     * Chunk into smaller collections.
     */
    public function chunk(int $size): self
    {
        return new self(array_map(
            fn($chunk) => new self($chunk),
            array_chunk($this->items, $size)
        ));
    }

    /**
     * Convert to JSON.
     */
    public function toJson(int $flags = 0): string
    {
        return json_encode($this->items, $flags);
    }

    public function jsonSerialize(): array
    {
        return $this->items;
    }

    public function getIterator(): \Traversable
    {
        return new \ArrayIterator($this->items);
    }

    public function offsetExists(mixed $offset): bool
    {
        return isset($this->items[$offset]);
    }

    public function offsetGet(mixed $offset): mixed
    {
        return $this->items[$offset] ?? null;
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        if ($offset === null) {
            $this->items[] = $value;
        } else {
            $this->items[$offset] = $value;
        }
    }

    public function offsetUnset(mixed $offset): void
    {
        unset($this->items[$offset]);
    }

    public function __toString(): string
    {
        return $this->toJson();
    }
}
