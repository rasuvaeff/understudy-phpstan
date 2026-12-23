<?php

declare(strict_types=1);

namespace Rasuvaeff\Understudy\PhpStan\Tests\Internal;

use PhpParser\Node\Name;
use Rasuvaeff\Understudy\PhpStan\Internal\ResolvedName;
use Testo\Assert;
use Testo\Codecov\Covers;
use Testo\Data\DataProvider;
use Testo\Test;

/**
 * @internal
 */
#[Test]
#[Covers(ResolvedName::class)]
final class ResolvedNameTest
{
    /**
     * @param array<string, mixed> $attributes
     */
    #[DataProvider('nameProvider')]
    public function prefersAResolvedNameThatIsAString(array $attributes, string $expected): void
    {
        Assert::same(ResolvedName::of(new Name('Short', $attributes)), $expected);
    }

    public static function nameProvider(): iterable
    {
        yield 'resolved to a string' => [['resolvedName' => 'App\Short'], 'App\Short'];
        // php-parser's own resolver leaves a node there.
        yield 'resolved to a node' => [['resolvedName' => new Name('App\Short')], 'Short'];
        yield 'not resolved' => [[], 'Short'];
    }
}
