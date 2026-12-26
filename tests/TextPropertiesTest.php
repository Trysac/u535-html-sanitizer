<?php

declare(strict_types=1);

namespace Trysac\HtmlSanitizer\Tests;

use PHPUnit\Framework\TestCase;
use Trysac\HtmlSanitizer\Policy;
use Trysac\HtmlSanitizer\Sanitizer;

/**
 * Property tests over generated inputs with a fixed seed.
 *
 * @internal
 */
final class TextPropertiesTest extends TestCase
{
    private const SEED = 20240607;

    private const CASES = 500;

    public function testSanitizeIsIdempotentAndInertForGeneratedInputs(): void
    {
        $random = new \Random\Randomizer(new \Random\Engine\Mt19937(self::SEED));
        for ($case = 0; $case < self::CASES; ++$case) {
            $input = self::generate($random);
            $once = Sanitizer::sanitize($input);
            self::assertSame($once, Sanitizer::sanitize($once), 'not idempotent for case ' . $case);
            self::assertSame([], OutputInspector::violations($once), 'unsafe output for case ' . $case);
        }
    }

    public function testSanitizeIsIdempotentForAnExtendedAndForAnOddPolicy(): void
    {
        $extended = Policy::default()->allow('img', ['src', 'alt'])->allow('textarea');
        $odd = Policy::empty()->allow('td')->allow('tr');
        $random = new \Random\Randomizer(new \Random\Engine\Mt19937(self::SEED + 1));
        for ($case = 0; $case < self::CASES; ++$case) {
            $input = self::generate($random);
            foreach ([$extended, $odd] as $policy) {
                $once = Sanitizer::sanitize($input, $policy);
                self::assertSame($once, Sanitizer::sanitize($once, $policy), 'not idempotent for case ' . $case);
            }
        }
    }

    public function testEmptyPolicyMatchesAnEscapedTextOracle(): void
    {
        $texts = [
            ['hello', 'hello'],
            [' ', ' '],
            ['a &amp; b', 'a &amp; b'],
            ['&lt;b&gt;', '&lt;b&gt;'],
            ['1 &gt; 0', '1 &gt; 0'],
            ['x&nbsp;y', 'x&nbsp;y'],
            ['&#233;', chr(195) . chr(169)],
        ];
        $noise = ['<b>', '</b>', '<i>', '<p>', '</p>', '<span>', '<foo>', '</foo>', '<!-- c -->', '<br>', '<a href="javascript:x">', '</a>'];
        $random = new \Random\Randomizer(new \Random\Engine\Mt19937(self::SEED + 2));
        for ($case = 0; $case < 300; ++$case) {
            $input = '';
            $expected = '';
            $count = $random->getInt(1, 10);
            for ($i = 0; $i < $count; ++$i) {
                if (0 === $random->getInt(0, 1)) {
                    $text = $texts[$random->getInt(0, count($texts) - 1)];
                    $input .= $text[0];
                    $expected .= $text[1];
                } else {
                    $input .= $noise[$random->getInt(0, count($noise) - 1)];
                }
            }
            self::assertSame($expected, Sanitizer::sanitize($input, Policy::empty()), 'oracle mismatch for case ' . $case);
        }
    }

    private static function generate(\Random\Randomizer $random): string
    {
        $pieces = [
            '<p>', '</p>', '<b>', '</b>', '<i>', '</i>', '<div>', '</div>', '<ul>', '<li>', '</ul>',
            '<table>', '<tr>', '<td>', '</table>', '<script>', '</script>', '<style>', '</style>',
            '<svg>', '</svg>', '<math>', '<mtext>', '<template>', '</template>', '<iframe>', '<noscript>',
            '<textarea>', '</textarea>', '<pre>', '</pre>', '<a href="javascript:alert(1)">', '<a href="/ok">',
            '</a>', '<img src=x onerror=alert(1)>', '<foo>', '</foo>', '<!--', '-->', '<?', '>', '<', '&',
            '&amp;', '&lt;', '&#10;', 'text', ' ', chr(10), chr(0), '"', chr(39), '<form>', '</form>',
            '<select>', '<option>', '<br>', '<hr>', '<h1>', '<button>', '<![CDATA[', ']]>', '<plaintext>',
            '<title>', '<body onload=x>', '<html>', '</body>', '<frameset>',
        ];
        $count = $random->getInt(1, 12);
        $input = '';
        for ($i = 0; $i < $count; ++$i) {
            $input .= $pieces[$random->getInt(0, count($pieces) - 1)];
        }

        return $input;
    }
}
