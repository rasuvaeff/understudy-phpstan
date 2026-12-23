<?php

declare(strict_types=1);

namespace Rasuvaeff\Understudy\PhpStan\Tests;

use Rasuvaeff\Understudy\PhpStan\ArgReturnType;
use Rasuvaeff\Understudy\PhpStan\BuilderReturnType;
use Rasuvaeff\Understudy\PhpStan\CaptorReturnType;
use Rasuvaeff\Understudy\PhpStan\Collector\CaptureCallCollector;
use Rasuvaeff\Understudy\PhpStan\Collector\HoistedMatcherCollector;
use Rasuvaeff\Understudy\PhpStan\Collector\MatcherCallCollector;
use Rasuvaeff\Understudy\PhpStan\Collector\SpecificationRangeCollector;
use Rasuvaeff\Understudy\PhpStan\Internal\BuilderType;
use Rasuvaeff\Understudy\PhpStan\Internal\Cardinality;
use Rasuvaeff\Understudy\PhpStan\Internal\ClosureShape;
use Rasuvaeff\Understudy\PhpStan\Internal\DoubleType;
use Rasuvaeff\Understudy\PhpStan\Internal\MatcherKind;
use Rasuvaeff\Understudy\PhpStan\Internal\MatcherName;
use Rasuvaeff\Understudy\PhpStan\Internal\ResolvedName;
use Rasuvaeff\Understudy\PhpStan\Internal\RestTail;
use Rasuvaeff\Understudy\PhpStan\Internal\SpecificationCheck;
use Rasuvaeff\Understudy\PhpStan\Internal\SpecificationExpr;
use Rasuvaeff\Understudy\PhpStan\Internal\SpecifiedCall;
use Rasuvaeff\Understudy\PhpStan\Internal\VerbNames;
use Rasuvaeff\Understudy\PhpStan\Internal\WireShape;
use Rasuvaeff\Understudy\PhpStan\RestArity;
use Rasuvaeff\Understudy\PhpStan\Rule\FluentCardinalityRule;
use Rasuvaeff\Understudy\PhpStan\Rule\MatcherLeakRule;
use Rasuvaeff\Understudy\PhpStan\Rule\RestSuggestionRule;
use Rasuvaeff\Understudy\PhpStan\Rule\SpecificationCallRule;
use Rasuvaeff\Understudy\PhpStan\Rule\SpecificationStaticCallRule;
use Rasuvaeff\Understudy\PhpStan\Rule\VoidReturnsRule;
use Rasuvaeff\Understudy\PhpStan\StaticBuilderReturnType;
use Rasuvaeff\Understudy\PhpStan\Tests\Support\InProcessPhpStan;
use Testo\Assert;
use Testo\Codecov\Covers;
use Testo\Test;

/**
 * The whole extension over the fixture projects, inside this process.
 *
 * `ExtensionIntegrationTest` asks the same of the real binary and counts the
 * reports; here every report of ours is compared whole — line, identifier and
 * message — because this is the suite the mutation gate can see.
 *
 * The fixture project `Edges` exists for this test alone: one line per
 * decision the other projects do not tell apart.
 *
 * @internal
 */
#[Test]
#[Covers(ArgReturnType::class)]
#[Covers(BuilderReturnType::class)]
#[Covers(CaptorReturnType::class)]
#[Covers(CaptureCallCollector::class)]
#[Covers(HoistedMatcherCollector::class)]
#[Covers(MatcherCallCollector::class)]
#[Covers(SpecificationRangeCollector::class)]
#[Covers(BuilderType::class)]
#[Covers(Cardinality::class)]
#[Covers(ClosureShape::class)]
#[Covers(DoubleType::class)]
#[Covers(MatcherKind::class)]
#[Covers(MatcherName::class)]
#[Covers(ResolvedName::class)]
#[Covers(RestTail::class)]
#[Covers(SpecificationCheck::class)]
#[Covers(SpecificationExpr::class)]
#[Covers(SpecifiedCall::class)]
#[Covers(VerbNames::class)]
#[Covers(WireShape::class)]
#[Covers(RestArity::class)]
#[Covers(FluentCardinalityRule::class)]
#[Covers(MatcherLeakRule::class)]
#[Covers(RestSuggestionRule::class)]
#[Covers(SpecificationCallRule::class)]
#[Covers(SpecificationStaticCallRule::class)]
#[Covers(VoidReturnsRule::class)]
#[Covers(StaticBuilderReturnType::class)]
final class ExtensionAnalysisTest
{
    private const string FIXTURES = __DIR__ . '/Integration/Fixtures';

    private const array KEPT = ['argument.type', 'arguments.count', 'class.notFound', 'method.notFound', 'offsetAccess.notFound'];

    public function reportsExactlyTheExpectedMistakes(): void
    {
        // One analysis for every project: each mutant pays for this test, and
        // most of its price is building the container.
        $report = InProcessPhpStan::analyse(glob(self::FIXTURES . '/*/src/*.php') ?: [], self::FIXTURES . '/phpstan.neon');

        Assert::same(self::render($report), rtrim((string) file_get_contents(self::FIXTURES . '/expected.txt')));
    }

    /**
     * Ours whole, a few of PHPStan's own by identifier: the ones our types
     * cause or must not silence. The rest of its opinions of these files are
     * its own business and change between versions.
     *
     * @param list<string> $report
     */
    private static function render(array $report): string
    {
        $lines = [];

        foreach ($report as $error) {
            [$place, $identifier] = explode(' ', explode(': ', $error)[0]);

            if (str_starts_with($identifier, 'understudy.') || $identifier === 'phpstan.dumpType') {
                $lines[] = $error;

                continue;
            }

            // Since core 1.2 PHPStan reports a value on a void method as an
            // argument type too.
            if (!\in_array($identifier, self::KEPT, strict: true)
                || $identifier === 'argument.type' && str_contains($place, 'Void.php:')
            ) {
                continue;
            }

            $lines[] = $place . ' ' . $identifier;
        }

        return implode("\n", $lines);
    }
}
