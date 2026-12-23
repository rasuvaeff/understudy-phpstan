# rasuvaeff/understudy-phpstan

[![Latest Stable Version](https://poser.pugx.org/rasuvaeff/understudy-phpstan/v)](https://packagist.org/packages/rasuvaeff/understudy-phpstan)
[![Total Downloads](https://poser.pugx.org/rasuvaeff/understudy-phpstan/downloads)](https://packagist.org/packages/rasuvaeff/understudy-phpstan)
[![Build](https://github.com/rasuvaeff/understudy-phpstan/actions/workflows/build.yml/badge.svg)](https://github.com/rasuvaeff/understudy-phpstan/actions/workflows/build.yml)
[![Static analysis](https://github.com/rasuvaeff/understudy-phpstan/actions/workflows/static-analysis.yml/badge.svg)](https://github.com/rasuvaeff/understudy-phpstan/actions/workflows/static-analysis.yml)
[![Psalm level](https://img.shields.io/badge/psalm-level_1-blue.svg)](https://github.com/rasuvaeff/understudy-phpstan/actions/workflows/static-analysis.yml)
[![PHP](https://img.shields.io/packagist/dependency-v/rasuvaeff/understudy-phpstan/php)](https://packagist.org/packages/rasuvaeff/understudy-phpstan)
[![License](https://img.shields.io/badge/license-BSD--3--Clause-blue.svg)](LICENSE.md)
[Русская версия](README.ru.md)

PHPStan extension for [understudy](https://github.com/rasuvaeff/understudy).

> Using an AI coding assistant? Point it at [llms.txt](llms.txt).

## Requirements

- PHP 8.3 - 8.6
- `phpstan/phpstan` ^2.2.2
- `nikic/php-parser` ^5.0
- `rasuvaeff/understudy` ^1.0

## Installation

```bash
composer require --dev rasuvaeff/understudy-phpstan
```

With [phpstan/extension-installer](https://github.com/phpstan/extension-installer)
that is all. Without it, include the extension yourself:

```neon
includes:
    - vendor/rasuvaeff/understudy-phpstan/extension.neon
```

## Usage

understudy specifies a call by making it inside a closure:

```php
when(fn () => $repository->find(Arg::int(min: 1)))->returns($book);
```

Four things about that line are invisible to PHPStan on its own, and this
extension is those four things.

### 1. A matcher fits whatever the contract declares

`Arg::int()` is declared `mixed`, because a matcher has to be passable
wherever a contract declares anything at all. At level 9 and above PHPStan
reports it as `Parameter #1 $id … expects int, mixed given` — correct about
the type, wrong about the code.

The extension types every matcher as `never`, the bottom type, which every
parameter accepts. **Nothing is suppressed.** A wrong argument beside a
matcher, a method the double does not have, the statements around the
closure — all keep their reports:

```php
when(fn () => $repository->rename(Arg::any(), 'not an int'));
//                                            ^^^^^^^^^^^^ still reported
when(fn () => $repository->missing(Arg::any()));
//                        ^^^^^^^ still reported
```

Below level 9 there is nothing to fix here — PHPStan does not check `mixed`
against a declared parameter — and the rest of the extension works at every
level.

A specification is any of understudy's call-closure verbs, in either
spelling: the free functions `when()`, `expect()`, `expectSequence()` and
`verify()`, the same names on `Understudy::`, and the readers that exist only
there — `calls()`, `lastCall()` and `verifySequence()`. Every closure of a
protocol counts, so a matcher in the third step of an `expectSequence()` is
read exactly like one in a `when()`.

Two more idioms are covered the same way:

- **`Arg::rest()`** legitimately passes fewer arguments than the contract
  declares — `when(fn () => $storage->recordOutcome('svc', Arg::rest()))` —
  so the `arguments.count` report is ignored wherever a call's last written
  argument is `Arg::rest()`. In a real call that is still a mistake, and it
  is reported as the mistake it is: `understudy.matcherLeak` names the leaked
  matcher (the engine answers the call itself with `ArgumentCountError`).
- **`Arg::captor()`**'s `$captor->capture()` is a matcher in method-call
  clothes: typed `never` like the `Arg::` factories (the receiver's type is
  what decides — a foreign `capture()` is left alone), not counted against
  "exactly one call per closure", and reported by `understudy.matcherLeak`
  when it reaches a real call. `Arg::captor()` itself is a factory, not a
  matcher, and legitimately lives outside the closure — it keeps its own type,
  `Captor<Foo>`, so `last()` and `all()` are typed by the class.

### 2. `returns()` is checked against the method being specified

The core declares `when(): WhenBuilder<mixed>`, and it has no choice: which
method is being specified is known only from the closure. The extension fills
the template parameter in, and PHPStan does the rest:

```php
when(fn () => $gate->open(1))->returns('yes');
// Parameter #1 ...$values of method WhenBuilder<bool>::returns() expects bool, string given.
```

`returns('abc')` on `: int` and `returns(true)` on `: false` are the same
report. PHPStan checks argument types from level 5, so below it these pass.

### 2a. A double of two contracts has the methods of both

`Understudy::for(A::class, B::class)` is typed `A&B` when every argument is a
written-out `::class` and every one after the first an interface. The methods
of `B` exist on the double, and a specification of one of them is checked like
any other.

### 3. `wire()` has the shape of the class it wired

```php
$wired = Understudy::wire(Checkout::class);

$wired['doubles']['repository'];  // Offset 'repository' does not exist on
                                  // array{books: BookRepository, clock: Clock}.
$wired['doubles']['clock']->tick();  // Call to an undefined method Clock::tick().
```

The shape says what the core builds, and only that. A parameter typed
`BookRepository&Auditor` is ONE double standing for both contracts, so the key
keeps the intersection and both halves stay callable. A parameter typed
`BookRepository|Clock` makes the core refuse the class outright — `CannotWire`,
because picking one of the two would be a guess — so no shape describes the
call at all and the core's own `array{sut: object, doubles: array<string,
object>}` stands. A dynamic class-string is left alone for the same reason.

A key exists only where the core builds a double. A parameter passed through
`$overrides` has none — `wire(Checkout::class, ['clock' => $clock])` makes
`$wired['doubles']['clock']` an `Offset 'clock' does not exist` — and neither
does a variadic tail. A class parameter with a default may keep that default
when the class cannot be doubled, so its key might not exist; an interface
with a default is still doubled. Overrides whose keys are not known make every
key possibly missing.

### 4. Specifications that cannot work are reported

Each of these has a runtime counterpart — the engine throws, or the
expectation never matches. Reporting them statically buys the one thing
runtime cannot: a specification that can never match is exactly the mistake a
green suite hides.

| Identifier | Reported when |
|---|---|
| `understudy.closure` | The closure specifies nothing, makes more than one call, or calls a static method a double cannot intercept |
| `understudy.cardinality` | `times(5, 2)`, a negative bound, `verify(…, never: true, times: 3)`, `times` beside a `minimum` |
| `understudy.matcher` | A matcher whose kind the parameter can never accept: `Arg::int()` where a `string` is declared; `containing()` against anything that cannot be an array; `count()` against a parameter that holds neither an array nor an object; `which()` and `whichProperty()` against one that holds no object; `instanceOf(Foo::class)` (written out) and a `Captor<Foo>`'s `capture()` against a parameter that holds no object, or only objects of a class unrelated to `Foo`. An interface on either side is never judged — not even against a final class, because a double of a final class can implement it |
| `understudy.returns` | `returns()` with anything but `null` on a method declared `void`, where no value is ever observed |
| `understudy.matcherLeak` | A matcher written outside a specification and outside a closure, where it reaches the code as a value. A matcher hoisted into a variable, stored on a property or written in a closure handed over later is not one: the closure has not run, and the specification that runs it is elsewhere |

One more identifier is an opt-in suggestion rather than a mistake — the
specification works as written:

| Identifier | Reported when |
|---|---|
| `understudy.rest` | Three or more `Arg::any()` at the end of a specified call, which `Arg::rest()` says in one word. Only where the two are the same specification — never for a method with a variadic parameter (the `any()` run pins the tail's length, `rest()` does not), never with a named or unpacked argument, and never when the call spells fewer arguments than the method requires or more than it declares |

PHPStan has no severity below an error, so a suggestion reported as one would
turn a green run red. It is therefore off by default; turn it on with:

```neon
parameters:
    understudy:
        suggestRest: true
```

Once on, it is reported like any other error; a single line can still be
silenced with `ignoreErrors` and `identifier: understudy.rest`.

The rules are silent whenever they are not sure. A refined parameter type —
`non-empty-string`, an int range — answers "maybe" to its plain kind, and a
matcher can produce a value that fits it, so nothing is reported. A false
accusation costs more than a missed one here, because the engine still
catches at runtime what the extension misses.

To silence one of them, use its identifier:

```neon
parameters:
    ignoreErrors:
        - identifier: understudy.matcherLeak
```

Those identifiers are stable. They are what a consumer writes into their own
`phpstan.neon`, and renaming one would silently stop an `ignoreErrors` entry
somebody relies on; a new rule gets a new identifier rather than reusing an
existing one. The **wording** of a message is not stable and a patch release may
reword one — match on the identifier, never on the sentence.

## Why `understudy.matcherLeak` exists

Typing every matcher as `never` is what lets one stand in for a typed
parameter, and it does so everywhere — including in a real call:

```php
$repository->find(Arg::int());  // not a specification: the matcher is the argument
```

Without a rule for it the extension would be *weaker* than no extension for
that mistake, because PHPStan would otherwise have reported the argument
itself. Saying it directly is also better than the type error it replaces: at
runtime the matcher reaches the code as a sentinel object, and the failure it
eventually causes names neither the matcher nor the line.

## Security

The extension runs inside PHPStan, reads source and reflection, and reports.
It executes no code from the project under analysis and writes nothing.

## Examples

See [examples/README.md](examples/README.md). The executable demonstration is
the set of fixture projects under `tests/Integration/Fixtures`, each analysed
by a real PHPStan process as part of `composer build` — including a control
run with the extension switched off, which is what tells a working extension
apart from one that loads and does nothing.

## The understudy family

| Package | What it is |
|---|---|
| [rasuvaeff/understudy](https://github.com/rasuvaeff/understudy) | The engine: doubles, matchers, expectations, verification. |
| [rasuvaeff/understudy-testo](https://github.com/rasuvaeff/understudy-testo) | Testo adapter — verification and reset around every test. |
| [rasuvaeff/understudy-phpunit](https://github.com/rasuvaeff/understudy-phpunit) | PHPUnit and Pest adapter — the same, through a trait. |
| [rasuvaeff/understudy-psalm](https://github.com/rasuvaeff/understudy-psalm) | Psalm plugin — matcher-aware specifications and misuse diagnostics. |
| **rasuvaeff/understudy-phpstan** *(this package)* | PHPStan extension — the same for PHPStan, plus its own rules. |

## Development

```bash
make build          # validate + normalize + require-checker + cs + psalm + test + integration
make test           # unit suite
make test-coverage  # unit suite with coverage
make mutation       # mutation testing
make release-check  # build + rector + bc-check + mutation
```

## License

BSD-3-Clause. See [LICENSE.md](LICENSE.md).
