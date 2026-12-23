<?php

declare(strict_types=1);

namespace Rasuvaeff\Understudy\PhpStan\Rule;

use PhpParser\Node;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\VoidType;
use Rasuvaeff\Understudy\PhpStan\Internal\SpecificationExpr;
use Rasuvaeff\Understudy\PhpStan\Internal\SpecifiedCall;

/**
 * `returns()` on a method that returns nothing.
 *
 * The builder's generic parameter cannot carry this: `WhenBuilder<void>` is
 * not a claim anybody can satisfy, so the type is left alone (see
 * `Internal\BuilderType`) and the complaint is made here, where it can say
 * what to do instead.
 *
 * A specification of a void method is perfectly normal, and so is `returns(null)`
 * on it. Any other value is refused by the core at run time, because nothing
 * could observe it.
 *
 * @implements Rule<MethodCall>
 *
 * @internal
 */
final class VoidReturnsRule implements Rule
{
    public const string IDENTIFIER = 'understudy.returns';

    #[\Override]
    public function getNodeType(): string
    {
        return MethodCall::class;
    }

    #[\Override]
    public function processNode(Node $node, Scope $scope): array
    {
        if (!$node->name instanceof Identifier
            || strtolower($node->name->toString()) !== 'returns'
        ) {
            return [];
        }

        // Anywhere on the chain, not only directly on the verb:
        // `when(...)->times(2)->returns(1)` and `->then()->returns(1)`
        // make the same claim as `when(...)->returns(1)`, and reading only
        // the immediate receiver found a `MethodCall` there and gave up — the
        // blindness `FluentCardinalityRule` had for `times()` until 0.5.0.
        $specification = $node->var;

        while ($specification instanceof MethodCall || $specification instanceof NullsafeMethodCall) {
            $specification = $specification->var;
        }

        if (!$specification instanceof FuncCall && !$specification instanceof StaticCall) {
            return [];
        }

        $verb = SpecificationExpr::verbOf($specification);

        if ($verb !== 'when' && $verb !== 'expect') {
            return [];
        }

        $closure = $specification->getArgs()[0]->value ?? null;

        if ($closure === null) {
            return [];
        }

        // `returns(null)` is the core's own way to say "this call does nothing":
        // PHP reads a void call as null, so that value is what is observed.
        if ($this->answersOnlyNull($node, $scope)) {
            return [];
        }

        $returnType = SpecifiedCall::of($closure, $scope)?->returnType();

        if (!$returnType instanceof VoidType) {
            return [];
        }

        return [
            RuleErrorBuilder::message(
                'This understudy specification cannot work: the specified method returns void, '
                . 'so no value of it is ever observed. Use returns(null) to answer with nothing, or '
                . 'answers() when the point is the side effect.',
            )
                ->identifier(self::IDENTIFIER)
                ->line($node->getStartLine())
                ->build(),
        ];
    }

    private function answersOnlyNull(MethodCall $node, Scope $scope): bool
    {
        $arguments = $node->getArgs();

        foreach ($arguments as $argument) {
            if ($argument->unpack || !$scope->getType($argument->value)->isNull()->yes()) {
                return false;
            }
        }

        return $arguments !== [];
    }
}
