<?php

declare(strict_types=1);

namespace Fixture\Edges;

use Rasuvaeff\Understudy\Understudy;

use function Rasuvaeff\Understudy\expect;
use function Rasuvaeff\Understudy\verify;
use function Rasuvaeff\Understudy\when;

/**
 * `returns()` on every receiver the rule has to tell apart. Whether PHPStan
 * adds a report of its own depends on the core's version, as in `WrongVoid`.
 */
final class EdgesVoid
{
    public function returnsOnEveryReceiver(Gate $gate, \Closure $specification): void
    {
        $close = static function () use ($gate): void {
            $gate->close();
        };

        when(static function () use ($gate): void {
            $gate->close();
        })->RETURNS(1);
        expect(static function () use ($gate): void {
            $gate->close();
        })->returns(1);
        Understudy::when(static function () use ($gate): void {
            $gate->close();
        })->returns(1);
        verify(static function () use ($gate): void {
            $gate->close();
        })->returns(1);
        when()->returns(1);
        when($specification)->returns(1);
        $stored = when($close);
        $stored->returns(1);
    }
}
