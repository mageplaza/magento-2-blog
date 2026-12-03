<?php
/**
 * Mageplaza
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Mageplaza.com license that is
 * available through the world-wide-web at this URL:
 * https://www.mageplaza.com/LICENSE.txt
 *
 * DISCLAIMER
 *
 * Do not edit or add to this file if you wish to upgrade this extension to newer
 * version in the future.
 *
 * @category    Mageplaza
 * @package     Mageplaza_Blog
 * @copyright   Copyright (c) Mageplaza (https://www.mageplaza.com/)
 * @license     https://www.mageplaza.com/LICENSE.txt
 */
declare(strict_types=1);

namespace Mageplaza\Blog\Test\Unit\Model\Post;

use Mageplaza\Blog\Model\Post\PlainText;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PlainTextTest extends TestCase
{
    /**
     * @dataProvider htmlProvider
     */
    #[DataProvider('htmlProvider')]
    public function testFromHtml(?string $html, string $expected): void
    {
        $this->assertSame($expected, PlainText::fromHtml($html));
    }

    public static function htmlProvider(): array
    {
        return [
            'null'           => [null, ''],
            'tags removed'   => ['<p><strong class="x">Hello</strong> <a href="http://a.b">world</a></p>', 'Hello world'],
            'blocks spaced'  => ['<p>one</p><p>two</p>', 'one two'],
            'nbsp'           => ['a&nbsp;b', 'a b'],
            'entities'       => ['Tom &amp; Jerry &quot;x&quot; &lt;tag&gt;', 'Tom & Jerry "x" <tag>'],
            'style dropped'  => ['<style>.a{color:red}</style>Text<script>var span=1;</script>', 'Text'],
            'whitespace'     => ["  a\n\t b  ", 'a b'],
            'unicode kept'   => ['<em>Tiếng Việt</em>', 'Tiếng Việt'],
        ];
    }
}
