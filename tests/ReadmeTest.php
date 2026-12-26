<?php

declare(strict_types=1);

namespace Trysac\HtmlSanitizer\Tests;

use PHPUnit\Framework\TestCase;

/**
 * Runs every PHP example of the README as a separate process and compares its output with the documented output.
 *
 * @internal
 */
final class ReadmeTest extends TestCase
{
    public function testEveryReadmeExampleRunsAndPrintsTheDocumentedOutput(): void
    {
        $root = dirname(__DIR__);
        $readme = file_get_contents($root . '/README.md');
        self::assertIsString($readme);
        $codeCount = preg_match_all('/```php\n(.*?)```/s', $readme, $code);
        $outputCount = preg_match_all('/```text\n(.*?)```/s', $readme, $output);
        self::assertGreaterThan(0, $codeCount);
        self::assertSame($codeCount, $outputCount);
        foreach ($code[1] as $index => $source) {
            self::assertArrayHasKey($index, $output[1]);
            self::assertSame(trim($output[1][$index]), trim(self::runExample($root, $source)));
        }
    }

    private static function runExample(string $root, string $source): string
    {
        $file = tempnam(sys_get_temp_dir(), 'readme');
        self::assertIsString($file);
        file_put_contents($file, $source);
        $process = proc_open([PHP_BINARY, $file], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $root);
        self::assertIsResource($process);
        self::assertArrayHasKey(1, $pipes);
        self::assertArrayHasKey(2, $pipes);
        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exit = proc_close($process);
        unlink($file);
        self::assertSame(0, $exit, (string) $stderr);
        self::assertIsString($stdout);

        return $stdout;
    }
}
