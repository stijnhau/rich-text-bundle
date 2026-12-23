<?php

declare(strict_types=1);

namespace Stijnhau\RichTextBundle\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Stijnhau\RichTextBundle\Format;
use Stijnhau\RichTextBundle\RichTextSanitizer;

final class RichTextSanitizerTest extends TestCase
{
    private const string LINK = 'rel="nofollow noopener noreferrer ugc" target="_blank"';

    #[DataProvider('posts')]
    public function testPost(string $html, string $clean): void
    {
        self::assertSame($clean, (new RichTextSanitizer())->sanitize($html));
    }

    /** @return iterable<string, array{string, string}> */
    public static function posts(): iterable
    {
        $formatted = '<p>a <strong>b</strong> <em>c</em> <u>d</u> <s>e</s><br />f</p><ul><li>g</li></ul><ol><li>h</li></ol><blockquote><p>i</p></blockquote>';
        yield 'what the editor writes stays' => [$formatted, $formatted];
        yield 'scripts and handlers' => ['<p onclick="x()">Hi<script>alert(1)</script></p>', '<p>Hi</p>'];
        yield 'styles and classes' => ['<p style="color:red" class="x">Hi</p>', '<p>Hi</p>'];
        yield 'unknown elements keep their text' => ['<span>One</span> <font>two</font>', 'One two'];
        yield 'images' => ['<p>Hi<img src="https://example.com/track.gif" onerror="x()"></p>', '<p>Hi</p>'];
        yield 'headings are for pages' => ['<h3>Hi</h3>', 'Hi'];
        yield 'web link' => ['<a href="https://example.com/a">x</a>', '<a href="https://example.com/a" '.self::LINK.'>x</a>'];
        yield 'mail link' => ['<a href="mailto:a@example.com">x</a>', '<a href="mailto:a&#64;example.com" '.self::LINK.'>x</a>'];
        yield 'script link' => ['<a href="javascript:alert(1)">x</a>', '<a '.self::LINK.'>x</a>'];
        yield 'data link' => ['<a href="data:text/html,x">x</a>', '<a '.self::LINK.'>x</a>'];
        yield 'link within the site' => ['<a href="/logout">x</a>', '<a '.self::LINK.'>x</a>'];
        yield 'own target and rel' => ['<a href="https://example.com" target="_top" rel="opener">x</a>', '<a href="https://example.com" '.self::LINK.'>x</a>'];
    }

    public function testPageAlsoAllowsHeadingsAndLinksWithinTheSite(): void
    {
        $html = '<h2>A</h2><h3>B</h3><h4>C</h4><p><a href="/rules">Rules</a></p>';

        self::assertSame(
            '<h2>A</h2><h3>B</h3><h4>C</h4><p><a href="/rules" '.self::LINK.'>Rules</a></p>',
            (new RichTextSanitizer())->sanitize($html, Format::Page),
        );
        self::assertSame('<p>A</p>', (new RichTextSanitizer())->sanitize('<p>A</p><script>x</script><img src="/a.png">', Format::Page));
    }

    public function testSanitizingTwiceChangesNothing(): void
    {
        $sanitizer = new RichTextSanitizer();
        $once = $sanitizer->sanitize('<p>Tom &amp; "Jerry" 🎉 <a href="https://example.com/?a=1&b=2">x</a></p>');

        self::assertSame($once, $sanitizer->sanitize($once));
    }

    #[DataProvider('formats')]
    public function testTooLongATextIsNotSilentlyShortened(Format $format): void
    {
        $html = '<p>'.str_repeat('é', $format->maxLength() + 1).'</p>';

        self::assertSame($html, (new RichTextSanitizer())->sanitize($html, $format));
    }

    /** @return iterable<string, array{Format}> */
    public static function formats(): iterable
    {
        foreach (Format::cases() as $format) {
            yield $format->value => [$format];
        }
    }

    public function testTheEditorOffersWhatTheServerKeeps(): void
    {
        $js = (string) file_get_contents(\dirname(__DIR__).'/assets/editor.js');

        self::assertSame(1, preg_match("/POST_ELEMENTS = '([^']+)'/", $js, $post));
        self::assertSame(1, preg_match('/page: `\$\{POST_ELEMENTS\}([^`]+)`/', $js, $page));
        self::assertSame(1, preg_match('/MAX_LENGTH = \{ post: (\d+), page: (\d+) \}/', $js, $lengths));

        self::assertSame(Format::Post->elements(), self::elements($post[1]));
        self::assertSame(Format::Page->elements(), self::elements($post[1].$page[1]));
        self::assertSame([Format::POST_MAX_LENGTH, Format::PAGE_MAX_LENGTH], [(int) $lengths[1], (int) $lengths[2]]);
    }

    /** @return list<string> the elements in a TinyMCE valid_elements rule */
    private static function elements(string $rule): array
    {
        return preg_split('#[,/]#', (string) preg_replace('/\[[^]]*\]|\#/', '', $rule)) ?: [];
    }

    #[DataProvider('plainTexts')]
    public function testToPlainText(string $html, string $text): void
    {
        self::assertSame($text, RichTextSanitizer::toPlainText($html));
        self::assertSame('' === $text, RichTextSanitizer::isBlank($html));
    }

    /** @return iterable<string, array{string, string}> */
    public static function plainTexts(): iterable
    {
        yield 'paragraphs' => ['<p>One.</p><p>Two.</p>', "One.\n\nTwo."];
        yield 'line breaks' => ['<p>One<br>two</p>', "One\ntwo"];
        yield 'entities' => ['<p>Don&#039;t &lt;panic&gt;</p>', "Don't <panic>"];
        yield 'words between inline tags keep their space' => ['<p><strong>fast</strong> <em>car</em></p>', 'fast car'];
        yield 'a list, one item per line' => ["<p>Need:</p>\n<ul>\n<li>Seats four</li>\n<li>No tracker</li>\n</ul>", "Need:\n\n• Seats four\n• No tracker"];
        yield 'an empty editor' => ['<p>&nbsp;</p><p><br></p>', ''];
    }

    public function testZeroWidthCharactersAreBlank(): void
    {
        self::assertTrue(RichTextSanitizer::isBlank("<p>\u{200B}&#8203;\u{FEFF}</p>"));
        self::assertFalse(RichTextSanitizer::isBlank('<p>0</p>'));
        self::assertFalse(RichTextSanitizer::isBlank('<p>👩‍🚀</p>'));
    }

    #[DataProvider('typed')]
    public function testFromPlainText(string $text, string $html): void
    {
        self::assertSame($html, RichTextSanitizer::fromPlainText($text));
    }

    /** @return iterable<string, array{string, string}> */
    public static function typed(): iterable
    {
        yield 'paragraphs and lines' => ["One\r\ntwo\r\n \r\nThree", '<p>One<br>two</p><p>Three</p>'];
        yield 'escaped' => ['1 < 2 & <script>', '<p>1 &lt; 2 &amp; &lt;script&gt;</p>'];
        yield 'already HTML' => ['<p>One</p>', '<p>One</p>'];
        yield 'nothing' => [" \n ", ''];
    }
}
