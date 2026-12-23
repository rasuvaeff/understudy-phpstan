# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## 1.2.2 — 2026-12-23

- Fixed: `understudy.returns` reported `returns(null)` on a `void` method, which
  the core accepts and documents as the way to answer with nothing. Any other
  value is still reported, in a sequence too.

## 1.2.1 — 2026-11-22

- **Changed:** PHP 8.6 is supported: the `php` constraint is widened to
  `8.3 - 8.6` (#59). CI runs PHP 8.6 as a regular matrix entry; the
  backward-compatibility job runs on PHP 8.5.

## 1.2.0 — 2026-11-21

- **Added.** `understudy.rest`, opt-in: three or more `Arg::any()` at the end
  of a specified call can be one `Arg::rest()` (#56). A suggestion under its own
  identifier, reported on the first `Arg::any()` of the run, and only where
  the two are the same specification: the engine records a non-variadic
  method's arguments by name, so both accept exactly the same calls. Never
  for a method with a variadic parameter, a named or unpacked argument, or a
  call spelling fewer arguments than required or more than declared.
  PHPStan has no severity below an error, so the rule is off by default and
  an upgrade reports nothing new; enable it with
  `parameters: understudy: suggestRest: true` (a `parametersSchema` entry,
  the rule registered through `conditionalTags`). The same rule and wording as
  `UnderstudyRestSuggestion` in understudy-psalm; the trailing-run logic is a
  shared `Internal\RestTail`, guarded by the fingerprint test.
- **Added.** `Arg::whichProperty()` (understudy 1.2.0) against a parameter
  that holds no object is reported under `understudy.matcher`, like
  `which()` (#52). The rest of #52 shipped in 1.1.0; its `returns()` half is
  PHPStan's own `argument.type`, pinned in `Fixtures/Returns`.

## 1.1.0 — 2026-11-20

- **Added.** `Understudy::for(A::class, B::class)` is typed `A&B` when every
  argument is a written-out `::class` and every one after the first an
  interface (#51). The methods of `B` exist on the double, and a
  specification of one of them gets its builder type and matcher checks like
  any other.
- **Added.** `understudy.matcher` knows more matcher kinds (#52):
  `Arg::containing()` against a parameter that cannot be an array,
  `Arg::count()` against one that holds neither an array nor an object,
  `Arg::which()` against one that holds no object, and
  `Arg::instanceOf(Foo::class)` (written out) and a `Captor<Foo>`'s
  `capture()` against a parameter that holds no object or only objects of a
  class unrelated to `Foo`. Same "only a definite no" rule, and the same
  decision table as the Psalm plugin: an interface on either side is never
  judged, not even against a final class, because a double of a final class
  can implement it.
- **Fixed.** `Arg::captor()` was typed `never` along with the matchers, so the
  captor and everything read off it (`last()`, `all()`) lost their type. It
  now keeps `Captor<Foo>`; only `capture()` is a matcher. At high levels a
  test reading `$captor->last()` may now see its real `Foo|null` type and the
  reports that come with it.
- **Fixed.** `when(fn () => $double->method(...))` — a first-class callable in
  a specification closure — was counted as the specified call. It is now
  reported as `understudy.closure` (the closure makes no call), which is what
  the engine says at runtime, and its arguments are no longer read (which
  threw for `$captor->capture(...)`).
- **Internal.** The analyser-independent code (`Cardinality`, `ClosureShape`,
  `VerbNames`) is token-identical to the Psalm plugin's copy and guarded by a
  fingerprint test present in both repositories. `namedLiterals()` moved into
  `Cardinality` and the single-call extractor into `ClosureShape`.

## 1.0.2 — 2026-11-20

- **Fixed.** The `wire()` shape no longer types keys the core never puts in
  `doubles` (#50). A parameter passed through `$overrides` has no key (its
  literal keys are read from the argument's type), overrides whose keys are not
  known make every key optional, a variadic tail has no key, and a class
  parameter with a default is optional, because the core keeps the default
  when the class cannot be doubled. `$wired['doubles']['clock']` after
  `wire(Foo::class, ['clock' => $x])` is now `offsetAccess.notFound` instead of
  passing analysis and failing at runtime. An overridden parameter whose type
  is a union of two classes no longer drops the whole shape: the core takes the
  override before it reads the type.
- deps: `vimeo/psalm` `^6.16` → `^7.2`. Psalm 7 cannot resolve the two linked
  templates of `CollectedDataNode::get()` (it substitutes `TCollector` into the
  `Collector<Node, TValue>` constraint), so `MatcherLeakRule` reads its
  collectors through a private generic bridge whose own signature carries the
  shape.

## 1.0.1 — 2026-09-27

- Package `type` changed to `phpstan-extension`. `phpstan/extension-installer` only registers packages of that type, so the README's "with extension-installer that is all" was previously untrue — the extension had to be included by hand. It now loads automatically, and the package is discoverable on Packagist (`type=phpstan-extension`).

## 1.0.0 — 2026-09-27

The stability release, following `rasuvaeff/understudy` 1.0.0. The extension's
diagnostic identifiers and configuration contract are unchanged from 0.5.4; a
project on the 0.x bridge upgrades by changing its engine constraint to `^1.0`.

- Requires `rasuvaeff/understudy` `^1.0`, following the family policy: the
  engine is released first and satellites follow it on the same major.

## 0.5.4 — 2026-09-19

- **Changed.** Accepts `rasuvaeff/understudy` `^0.12` alongside `^0.9 || ^0.10 || ^0.11`: the engine's 0.12.0 runs a specification closure exactly once (the nested-call probe that re-ran it is gone) and refuses two calls side by side as it does a nested pair; this package reads neither, so the bridge is widened, not moved.

## 0.5.3 — 2026-09-18

- **Changed.** Accepts `rasuvaeff/understudy` `^0.11` alongside `^0.9 || ^0.10`: the engine's 0.11.0 adds a refusal where there was a fatal, a nested-call check and a `returns()` type check, none of which this package reads; the bridge is widened, not moved.

## 0.5.2 — 2026-09-06

- Requires `rasuvaeff/understudy` `^0.9 || ^0.10`. The engine's 0.10 closes six
  defects of the 1.0 review, the widest of them being that an optional
  parameter no longer has to be spelled in a specification: `when(fn () =>
  $repository->find(1))` now matches a contract whose remaining parameters
  carry defaults, and an unspelled position is rendered as `…` in reports so
  it is never mistaken for a written `any()`. Nothing this extension does changes
  — the arity suppression it carries is about `Arg::rest()`, which still
  covers the contract's *required* parameters and only those.
- Drops the `^0.8` term, as 0.5.1 said it would in the release that
  follows the engine's.

## 0.5.1 — 2026-09-05

- Allows `rasuvaeff/understudy` `^0.8 || ^0.9`. A bridge, not a widening for
  its own sake: the engine's 0.9 is the 1.0 candidate — every contract decision
  of the 1.0 review lands there, and 1.0 follows once it has been driven by real
  packages — and a project taking it must be able to keep this extension without a
  window in which `composer require` silently installs the 0.8 engine beside
  it. The `^0.8` term is dropped in the release that follows the engine's.
- **`understudy.returns` is reported past the first link of the chain.**
  `when(fn () => $gate->close())->times(2)->returns(null)` and
  `->throws(…)->then()->returns(null)` on a `void` method were silent while
  the direct form was reported: the rule read only the immediate receiver of
  `returns()`, found a `MethodCall` there and gave up — the blindness
  `FluentCardinalityRule` had for `times()` until 0.5.0. It walks the chain
  down to the verb now. Fixes #31.
- Rector is green again, which it had not been since 0.3.0: `rector.php`
  skips the fixture projects — they are the test input, and
  `SortCallLikeNamedArgsRector` would have rewritten the `Misuse` fixture
  that pins named bounds in either order into the order that never showed the
  bug — and the remaining suggestions are applied. `composer release-check`
  is what gates a tag, and it had been red under green builds.
- `infection/infection` moves to `^0.35`, the monorepo's single-major form.
- Documentation no longer dates the `Arg::rest()` and `Arg::captor()` idioms to
  «understudy 0.4»: with a floor of `^0.8` every engine this package installs
  beside has them.

## 0.5.0 — 2026-09-05

- Requires `rasuvaeff/understudy` `^0.8`, and requires it as a single term. The
  accumulating union it carried (`^0.4 || ^0.5 || …`) had to be widened by hand
  on every core release, and a package that misses one becomes uninstallable
  beside its own engine.
- **`->returns(...)->times(5, 2)` is reported as impossible again.** The
  cardinality rule read only the immediate receiver of `times()`, so it fired
  on `expect(...)->times(5, 2)` and stayed silent on every spelling with a link
  in between — including the one the engine's own README recommends for a
  repeated call.
- **`times(maximum: 5, minimum: 1)` is no longer reported as impossible.** The
  bounds were read positionally, so a named call with the arguments in the
  other order looked like `(5, 1)`. Correct code turned red, with no way around
  it but removing the extension.
- **A specification that reaches its double through a helper is silent.**
  `when(fn () => $this->gate()->find(1))`, `$double->find($this->id())` and
  `$this->passThrough($double->find(1))` were all reported as "the closure
  makes 2 calls". The engine throws on the first call that lands on a double
  and never sees the rest, so a call that is the receiver of another, or one
  made on `$this`, is not a second specified call. The total still answers "no
  call at all", so a specification that reaches its double only through a
  helper is not accused of specifying nothing either.
- **`understudy.matcherLeak` no longer accuses a matcher that arrives
  indirectly.** The rule compares file offsets against the textual range of the
  `when()` call, so a matcher hoisted into a variable, stored on a property or
  written inside a closure handed over later fell outside every range and was
  called a leak. A matcher inside any closure is now left alone — the closure
  has not run — and a matcher that is assigned rather than passed is nobody's
  argument.
- **`wire()` builds a shape for a `?Contract` parameter.** Null in the union
  answered no class name, so no shape was built for the key and
  `$wired['doubles']['clock']` stayed `object` — "Call to an undefined method
  object::now()" on working code, against a docblock promising that `?Contract`
  is the same double.
- Includes the matcher-location and returned-call fixes merged after 0.4.1
  (#23), which had not been released.

## 0.4.1 — 2026-09-04

- **Documentation review fixes.** Requirements now lists the direct
  `nikic/php-parser` dependency; llms.txt names the engine constraint. The
  Usage section is titled «Usage» like the rest of the family. AGENTS.md's
  require-checker rule states what the gate really catches: symbols referenced
  in code, not annotation-only ones.

## 0.4.0 — 2026-09-04

A minor rather than a patch: `verify($call, times: -1)` is a report the
extension did not make before, so a consumer's own code can draw a diagnostic
it did not draw yesterday.

- Allow `rasuvaeff/understudy` `^0.7`. Widened rather than raised.
- `verify($call, times: -1)` is reported. `verifyProblem()` fell through to
  the `minimum`/`maximum` pair and dropped `times` on the way, so a negative
  exact count reached no check at all. It has a unit test rather than a
  fixture on purpose: `verify()` declares `int<0, max>|null`, so wherever
  PHPStan checks that annotation it reports the argument itself and this rule
  never speaks — what the rule buys is the levels where it does not, and these
  rules run at every level, including 0.
- `RestArity` says why it differs from the Psalm sibling on `Arg::rest()`.
  Both packages answer the same question and neither is a shortcut: there a
  leaked matcher has no rule of its own, so the narrower scope is what keeps
  the diagnostic alive; here `Rule\MatcherLeakRule` says it louder.
- The `VerbNames` docblock carries the history its Psalm counterpart had —
  the `calls()` closure reported as a leak while dogfooding, and `lastCall()`
  silently outside every rule. The two copies had drifted apart, and the
  lesson is the same in both.

## 0.3.0 — 2026-09-04

A minor rather than a patch: the misuse rules now fire inside
`expectSequence()`, where they were silently absent, so a consumer's own code
can draw a diagnostic it did not draw before.

- Allow `rasuvaeff/understudy` `^0.6`. Widened rather than raised: the
  extension works against 0.4, 0.5 and 0.6, and consumers on the older ones
  should not be cut off from it.

- **`wire()`'s shape disagreed with the core on a parameter naming more than
  one contract.** An intersection — `BookRepository&Auditor` — is ONE double
  standing for both, which is what `Wire::resolve()` builds; the extension
  dropped the parameter, so its key was reported as a missing offset on code
  that wires and runs. A union of two object types makes the core refuse the
  class outright (`CannotWire`), and reporting a missing key there named the
  wrong mistake: no shape describes a call that never returns, so none is
  produced. Fixes #16.

- The mutation gate rises from 95 to 97. Re-measured on PHP 8.4, the version
  the coverage job pins: 188 of 191 mutants killed, 98.43%, with the same
  three equivalent survivors the config already names. The gate is one mutant
  below the measurement rather than a round number three points under it.

- `expectSequence()` is recognised as a specification verb. It was known to
  neither spelling's list, so `SpecificationRangeCollector` never recorded the
  call and `understudy.matcherLeak` was reported for every matcher inside an
  armed protocol — a false report on code the engine accepts. The closure and
  matcher-kind rules were silently absent on the same closures. Fixes #13.
- `VerbNamesTest` now walks the core's own public surface and fails when a
  closure-taking verb is missing from either list. `expectSequence()` was the
  second verb to fall outside every rule after `lastCall()`; a list nobody
  checks is what let both happen.
- Both READMEs say what was only implied: the `understudy.*` identifiers are
  stable, because they are what a consumer writes into `ignoreErrors`, while
  the wording of a message is not.

## 0.2.1 — 2026-09-03

- The Requirements section of both READMEs said `rasuvaeff/understudy` `^0.1`
  while `composer.json` has required `^0.4` since 0.2.0.
- Allow `rasuvaeff/understudy` `^0.5`. Widened rather than raised: the
  extension works against both, and 0.4 consumers should not be cut off from
  it.

## 0.2.0 — 2026-08-28

A minor rather than a patch: new behaviour toward the consumer's own code
(an ignored arity report, a newly typed matcher) and a raised dependency
floor are both boundaries Composer's caret already treats as breaking on 0.x.

- The `rasuvaeff/understudy` floor rises to `^0.4`: the fixtures that prove
  the new behaviour are written in the 0.4 idioms, and a lowest-versions run
  against 0.1 would be proving nothing. Consumers on an older understudy stay
  on the 0.1.x line of this package.
- **understudy 0.4 idioms** (rasuvaeff/understudy-phpstan#6). `Arg::rest()`:
  the `arguments.count` report is ignored (via an `IgnoreErrorExtension`)
  wherever a call's last written argument is `Arg::rest()`; in a real call
  the line is reported once, as `understudy.matcherLeak` — the leak is the
  actual mistake, and the engine answers the call with `ArgumentCountError`.
  `Arg::captor()`: `$captor->capture()` is typed `never` like the `Arg::`
  factories when the receiver is a `Captor`, no longer counts against
  "exactly one call per closure", and is reported by `understudy.matcherLeak`
  when it reaches a real call; `Arg::captor()` itself stopped being collected
  as a matcher — it is the factory, legitimately outside any specification,
  and was falsely reported as a leak.

## 0.1.3 — 2026-08-28

- Allow `rasuvaeff/understudy` `^0.4`: `Arg::rest()`, `Arg::captor()`,
  `Understudy::delegate()`, `Understudy::lean()` and rendered property hooks
  are all additive — the adapter needs no code change.

## 0.1.2 — 2026-08-27

- Allow `rasuvaeff/understudy` `^0.3` (the engine refuses colliding same-call
  `when()`/`expect()` registrations with `ConflictingExpectation` from 0.3.0;
  nothing in this adapter changes behaviour).

## 0.1.1 — 2026-08-27

- Accept `rasuvaeff/understudy` 0.2 alongside 0.1. Nothing in the adapter
  changes; the core's 0.2.0 is additive, and on 0.x Composer's caret treats a
  minor as a boundary, so the constraint has to say so explicitly. Widening it
  breaks no existing install.

- **The release workflow waits for the matrix build instead of judging it
  mid-flight.** A tag pushed right after the merge arrived while master's own
  build was still running, and the guard read a `null` conclusion as a failed
  one, refusing to create the GitHub Release. Hit for real on the core package
  while tagging `v0.1.1`. No effect on the package itself.

## 0.1.0 — 2026-08-25

- Initial development: the PHPStan extension of the understudy family.
  Matchers are typed `never` so one may stand in for a declared parameter at
  level 9 and above without a single diagnostic being suppressed; `when()`
  and `expect()` get the builder type they really produce, so `returns()` and
  `answers()` are checked against the method being specified;
  `Understudy::wire()` gets the shape read off the constructor; and five
  rules report specifications that cannot work — `understudy.closure`,
  `understudy.cardinality`, `understudy.matcher`, `understudy.returns` and
  `understudy.matcherLeak`.
