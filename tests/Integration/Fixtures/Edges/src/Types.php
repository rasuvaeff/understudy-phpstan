<?php

declare(strict_types=1);

namespace Fixture\Edges;

use Rasuvaeff\Understudy\Understudy;

use function PHPStan\dumpType;
use function Rasuvaeff\Understudy\expect;
use function Rasuvaeff\Understudy\when;

/**
 * The types the extension fills in, and the ones it leaves to the core's own
 * declaration.
 */
final class Types
{
    public function builders(Gate $gate, string $method): void
    {
        dumpType(when(static fn(): int => $gate->count()));
        dumpType(expect(static fn(): int => $gate->count()));
        dumpType(Understudy::when(static fn(): int => $gate->count()));
        dumpType(Understudy::expect(static fn(): int => $gate->count()));
        dumpType(when(static fn() => $gate->anything()));
        dumpType(when(static fn() => $gate->{$method}()));
        dumpType(when());
    }

    /**
     * @param class-string $class
     */
    public function doubles(string $class, Audit $audit, string $name): void
    {
        dumpType(Understudy::for(Gate::class));
        dumpType(Understudy::for(Gate::class, Audit::class));
        dumpType(Understudy::for(Pen::class, Audit::class));

        dumpType(Understudy::for($class));
        dumpType(Understudy::for(Gate::class, Pen::class));
        dumpType(Understudy::for(Gate::class, $class));
        dumpType(Understudy::for(Gate::class, Missing::class));
        dumpType(Understudy::for(Gate::class, ...Audit::class));
        dumpType(Understudy::for(Gate::class, second: Audit::class));
        dumpType(Understudy::for(Gate::class, Clock::class()));
        dumpType(Understudy::for(Gate::class, $audit::class));
        dumpType(Understudy::for(Gate::class, Clock::BOOK));
        dumpType(Understudy::for(Gate::class, Clock::{$name}));
    }

    /**
     * @param class-string $class
     * @param array{clock?: Clock} $perhaps
     * @param array<string, mixed> $unknown
     * @param list<array<string, mixed>> $rest
     */
    public function wires(
        string $class,
        Gate $gate,
        Clock $clock,
        array $perhaps,
        array $unknown,
        array $rest,
        bool $flag,
    ): void {
        dumpType(Understudy::wire(Wired::class));
        dumpType(Understudy::wire(Wired::class, ['gate' => $gate]));
        dumpType(Understudy::wire(Wired::class, overrides: ['times' => 1, 'clock' => $clock]));
        dumpType(Understudy::wire(Wired::class, $perhaps));
        dumpType(Understudy::wire(Wired::class, $unknown));
        dumpType(Understudy::wire(Wired::class, ...$rest));
        dumpType(Understudy::wire(Wired::class, ...[['gate' => $gate]]));
        dumpType(Understudy::wire(Wired::class, $flag ? ['gate' => $gate] : ['clock' => $clock]));
        dumpType(Understudy::wire(Wired::class, $flag ? ['gate' => $gate, 'clock' => $clock] : ['clock' => $clock]));

        // No shape of ours. Only `doubles`: what the core declares for `sut`
        // depends on its version.
        dumpType(Understudy::wire());
        dumpType(Understudy::wire($class));
        dumpType(Understudy::wire(Missing::class)['doubles']);
        dumpType(Understudy::wire(Bare::class)['doubles']);
        dumpType(Understudy::wire(Scalars::class)['doubles']);
        dumpType(Understudy::wire(Refused::class)['doubles']);
    }
}
