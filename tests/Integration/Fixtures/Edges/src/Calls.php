<?php

declare(strict_types=1);

namespace Fixture\Edges;

use Rasuvaeff\Understudy\Arg;
use Rasuvaeff\Understudy\Understudy;

use function Rasuvaeff\Understudy\expect;
use function Rasuvaeff\Understudy\verify;
use function Rasuvaeff\Understudy\when;

/**
 * Leaks, chains and arguments that a guard has to tell apart from their
 * neighbours. What each line draws is written in `expected.txt`.
 */
final class Calls
{
    /**
     * Assigning the result of a real call hoists nothing.
     */
    public function leaksInsideAnAssignment(Gate $gate): void
    {
        $opened = $gate->open(Arg::int());
        $passed = Namesake::pass($gate->open(Arg::int()));
    }

    /**
     * Inside the call, but not inside a closure: silent by the range of the
     * specification. The leak that follows each is still a leak.
     */
    public function matchersHandedToAHelperInsideASpecification(Gate $gate): void
    {
        $hoisted = Arg::int();
        $ids = Arg::captor();

        when($this->opening($gate, Arg::int()));
        $gate->open(Arg::int());

        when($this->opening($gate, $ids->capture()));
        $gate->open($ids->capture());
    }

    public function captorsAreNotMatchers(Gate $gate, string $method): void
    {
        $this->hold(Arg::Captor());
        $ids = Arg::captor();
        $later = static fn(): bool => $gate->open($ids->capture());

        $ids->all();
        $ids->{$method}();
        (new Camera())->capture();
        (new Recorder())->capture($gate);
    }

    /**
     * `Arg::rest()` silences the arity of its own call and nothing else.
     */
    public function arityIsSilencedForRestOnly(Gate $gate): void
    {
        when(static fn(): bool => $gate->tail('one', Arg::rest()));
        $gate->open();
    }

    public function boundsReadFromTheChain(Gate $gate, string $method): void
    {
        expect(static fn(): bool => $gate->open(1))->times(minimum: 5, maximum: 2);
        expect(static fn(): bool => $gate->open(1))->times(maximum: 2, minimum: 5);
        expect(static fn(): bool => $gate->open(1))->TIMES(5, 2);
        expect(static fn(): bool => $gate->open(1))->times(5, 2, 1);
        expect(static fn(): bool => $gate->open(1))->times(minimum: 5, most: 2);
        when(static fn(): int => $gate->count())->returns(5, 2);
        when(static fn(): int => $gate->count())->{$method}(5, 2);
        (new Namesake())->times(5, 2);
    }

    /**
     * A closure kept in a variable is not read, and neither is what stands
     * beside it.
     */
    public function aSpecificationNotWrittenOut(Gate $gate): void
    {
        $specification = static fn(): bool => $gate->open(1);

        verify($specification, times: 3, never: true);
    }

    public function severalMistakesInOneCall(Gate $gate): void
    {
        when(static function () use ($gate): void {
            $gate->rename(Arg::int(), Arg::string());
        });
        when(static fn(): bool => $gate->open(1, Arg::string()));
        Understudy::verifySequence(
            static fn(): bool => $gate->tail(1, Arg::any(), Arg::any(), Arg::any()),
            static fn(): bool => $gate->tail(2, Arg::any(), Arg::any(), Arg::any()),
        );
    }

    /**
     * Too few arguments for `rest()` to mean the same, and a tail in a
     * closure no verb reads.
     */
    public function tailsThatAreNotSuggestions(Gate $gate): void
    {
        when(static fn(): bool => $gate->tail(Arg::any(), Arg::any(), Arg::any()));
        $this->hold(static fn(): bool => $gate->tail(1, Arg::any(), Arg::any(), Arg::any()));
        Namesake::pass((static fn(): bool => $gate->tail(1, Arg::any(), Arg::any(), Arg::any()))());
        array_map(static fn(): bool => $gate->tail(1, Arg::any(), Arg::any(), Arg::any()), [1]);
    }

    /**
     * Against `pen(Pen $pen)`, a `Book` is a mistake — when it is certain
     * that a `Book` is what is named.
     */
    public function classesThatAreNotWrittenOut(Gate $gate, Book $book, string $name): void
    {
        $books = Arg::captor(Book::class);

        when(static fn(): bool => $gate->pen(Arg::instanceOf(Book::class)));
        when(static fn(): bool => $gate->pen($books->capture()));

        when(static fn(): bool => $gate->pen(Arg::instanceOf(Missing::class)));
        when(static fn(): bool => $gate->pen(Arg::instanceOf(Namesake::class())));
        when(static fn(): bool => $gate->pen(Arg::instanceOf($book::class)));
        when(static fn(): bool => $gate->pen(Arg::instanceOf(Namesake::BOOK)));
        when(static fn(): bool => $gate->pen(Arg::instanceOf(Namesake::{$name})));
        when(static fn(): bool => $gate->pen($books->last()));
        when(static fn(): bool => $gate->pen($books->{$name}()));
        when(static fn(): bool => $gate->pen($books->capture(1)));
        when(static fn(): bool => $gate->pen(Namesake::capture()));
        when(static fn(): bool => $gate->pen((new Camera())->capture()));
    }

    private function hold(mixed $value): void {}

    /**
     * @return \Closure(): bool
     */
    private function opening(Gate $gate, mixed $matcher): \Closure
    {
        return static fn(): bool => $gate->open(7);
    }
}
