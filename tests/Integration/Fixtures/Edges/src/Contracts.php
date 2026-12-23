<?php

declare(strict_types=1);

namespace Fixture\Edges;

interface Gate
{
    public function open(int $code): bool;

    public function rename(string $name, int $times): void;

    public function count(): int;

    public function anything(): mixed;

    public function close(): void;

    public function tail(int $a, int $b, int $c, int $d, int $e = 0): bool;

    public function pen(Pen $pen): bool;
}

interface Clock
{
    public const string BOOK = 'book';

    /**
     * Not `Clock::class`, whatever it looks like.
     */
    public static function class(): string;

    public function now(): int;
}

interface Audit
{
    public function record(string $event): bool;
}

abstract class Pen {}

abstract class Book {}

/**
 * Members named after the ones the extension looks for.
 */
final class Namesake
{
    public const string BOOK = 'book';

    public static function class(): string
    {
        return Clock::class;
    }

    public static function pass(bool $value): bool
    {
        return $value;
    }

    public static function capture(): Pen
    {
        throw new \LogicException('Never run');
    }

    public function times(int $minimum, int $maximum): int
    {
        return $minimum + $maximum;
    }
}

final class Recorder
{
    /**
     * @template T of object
     *
     * @param T $value
     *
     * @return T
     */
    public function capture(object $value): object
    {
        return $value;
    }
}

/**
 * The same method name as a captor's, and just as few arguments.
 */
final class Camera
{
    public function capture(): Book
    {
        throw new \LogicException('Never run');
    }
}

#[\Attribute]
final readonly class Marked
{
    public function __construct(public int $value) {}
}

#[Marked(1, 2)]
final class AttributeWithTooManyArguments {}

final class Bare {}

final readonly class Scalars
{
    public function __construct(public int $times) {}
}

final readonly class Wired
{
    public function __construct(
        public int $times,
        public Gate $gate,
        public Clock $clock,
    ) {}
}

final readonly class Refused
{
    public function __construct(
        public Gate $gate,
        public Gate|Clock $either,
    ) {}
}
