<?php

declare(strict_types=1);

namespace Fixture\Returns;

use Rasuvaeff\Understudy\Understudy;

use function Rasuvaeff\Understudy\when;

/**
 * Values given to `close(): void`. Kept apart from `Wrong`: since core 1.2
 * PHPStan reports these as an argument type too, and before it does not, so
 * only our own identifier can be counted here.
 */
final class WrongVoid
{
    /**
     * A void method has no value to hand back, and the builder's template
     * parameter cannot say so: `WhenBuilder<void>` is not a claim anybody
     * can satisfy. `Rule\VoidReturnsRule` says it instead, for anything but
     * `null`.
     */
    public function returnsOnAVoidMethod(): void
    {
        $gate = Understudy::for(Gate::class);

        when(static function () use ($gate): void {
            $gate->close();
        })->returns(1);
    }

    /**
     * The same claim past the first link of the chain. Reading only the
     * immediate receiver of `returns()` found a `MethodCall` there and gave
     * up, so both of these were silent while the form above was reported.
     */
    public function returnsOnAVoidMethodAfterTimes(): void
    {
        $gate = Understudy::for(Gate::class);

        when(static function () use ($gate): void {
            $gate->close();
        })->times(2)->returns(1);
    }

    public function returnsOnAVoidMethodAfterThen(): void
    {
        $gate = Understudy::for(Gate::class);

        when(static function () use ($gate): void {
            $gate->close();
        })->throws(new \RuntimeException('closed'))->then()->returns(1);
    }

    public function aValueAfterANullInASequence(): void
    {
        $gate = Understudy::for(Gate::class);

        when(static function () use ($gate): void {
            $gate->close();
        })->returns(null, 1);
    }
}
