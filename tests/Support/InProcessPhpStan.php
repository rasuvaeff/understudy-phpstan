<?php

declare(strict_types=1);

namespace Rasuvaeff\Understudy\PhpStan\Tests\Support;

use PHPStan\Analyser\Analyser;
use PHPStan\Analyser\AnalyserResultFinalizer;
use PHPStan\Analyser\Error;
use PHPStan\Analyser\NodeScopeResolver;
use PHPStan\DependencyInjection\ContainerFactory;
use PHPStan\Parser\PathRoutingParser;

/**
 * Runs PHPStan with the extension inside the test process.
 *
 * `ExtensionIntegrationTest` starts the real binary, and coverage does not
 * follow a child process: every rule would be a mutant nobody can kill.
 * Results are not kept between calls on purpose — Infection runs only the
 * tests that cover a mutated line, and a remembered result hides the mutant.
 *
 * PHPStan promises no stability for these classes. The integration suite is
 * what proves that both ways of running it agree.
 */
final class InProcessPhpStan
{
    /**
     * @param list<non-empty-string> $files
     * @param non-empty-string $config
     *
     * @return list<string> `file:line identifier: message`, files relative to the config
     */
    public static function analyse(array $files, string $config): array
    {
        $root = \dirname(__DIR__, 2);

        foreach ($files as $file) {
            require_once $file;
        }

        // The compiled container is shared by the runs of one process only:
        // two processes writing the same cache race each other.
        $temp = sys_get_temp_dir() . '/understudy-phpstan-' . getmypid();

        if (!is_dir($temp)) {
            mkdir($temp);
            register_shutdown_function(self::remove(...), $temp);
        }

        $container = (new ContainerFactory($root))->create(
            $temp,
            [
                'phar://' . $root . '/vendor/phpstan/phpstan/phpstan.phar/conf/config.level9.neon',
                $config,
            ],
            $files,
            [$root],
        );

        $container->getByType(NodeScopeResolver::class)->setAnalysedFiles($files);
        /** @var PathRoutingParser $parser */
        $parser = $container->getService('pathRoutingParser');
        $parser->setAnalysedFiles($files);

        $result = $container->getByType(Analyser::class)->analyse($files, null, null, debug: true, allAnalysedFiles: $files);
        $result = $container->getByType(AnalyserResultFinalizer::class)->finalize($result, onlyFiles: false, debug: true)->getAnalyserResult();

        foreach ($result->getInternalErrors() as $error) {
            throw new \RuntimeException($error->getMessage());
        }

        $errors = $result->getErrors();
        usort($errors, static fn(Error $a, Error $b): int => [$a->getFile(), $a->getLine(), $a->getMessage()] <=> [$b->getFile(), $b->getLine(), $b->getMessage()]);

        return array_map(static fn(Error $error): string => \sprintf(
            '%s:%d %s: %s',
            substr($error->getFile(), \strlen(\dirname($config)) + 1),
            $error->getLine() ?? 0,
            $error->getIdentifier() ?? '',
            $error->getMessage(),
        ), $errors);
    }

    private static function remove(string $directory): void
    {
        $entries = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );

        /** @var \SplFileInfo $entry */
        foreach ($entries as $entry) {
            $entry->isDir() ? rmdir($entry->getPathname()) : unlink($entry->getPathname());
        }

        rmdir($directory);
    }
}
