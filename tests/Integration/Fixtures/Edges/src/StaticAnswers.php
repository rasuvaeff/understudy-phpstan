<?php

declare(strict_types=1);

namespace Fixture\Edges;

use Rasuvaeff\Understudy\Understudy;

final class StaticAnswers
{
    public function anAnswerOfTheWrongShape(Gate $gate): void
    {
        Understudy::when(static fn(): int => $gate->count())->returns('one');
    }
}
