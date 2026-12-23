<?php

declare(strict_types=1);

namespace Stijnhau\RichTextBundle;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;

/**
 * Cuts HTML from an editor down to what its Format allows. Endpoints can be
 * called directly, bypassing any editor, so this is what stands between a
 * crafted <script>/onclick and the page.
 */
final class RichTextSanitizer
{
    /** @var array<string, HtmlSanitizer> */
    private array $sanitizers = [];

    public function sanitize(string $html, Format $format = Format::Post): string
    {
        return ($this->sanitizers[$format->value] ??= new HtmlSanitizer($format->sanitizerConfig()))->sanitize($html);
    }

    /** Whether the HTML has any visible text (an editor's empty "<p><br></p>" doesn't). */
    public static function isBlank(string $html): bool
    {
        // \p{Cf}: zero-width characters.
        return '' === preg_replace('/[\s\p{Z}\p{Cf}]+/u', '', self::toPlainText($html));
    }

    /**
     * The HTML as plain text: a blank line between paragraphs, a bullet per
     * list item. For previews, notifications and clients without HTML.
     */
    public static function toPlainText(string $html): string
    {
        // Editors put line breaks between tags; only the tags themselves count.
        $html = preg_replace('#>\s*\n\s*<#', '><', $html) ?? $html;
        $html = preg_replace('#<br\s*/?>#i', "\n", $html) ?? $html;
        $html = preg_replace('#<li\b[^>]*>#i', '• ', $html) ?? $html;
        $html = preg_replace('#</li>#i', "\n", $html) ?? $html;
        $html = preg_replace('#</(p|div|ul|ol|blockquote|h[1-6])>#i', "\n\n", $html) ?? $html;
        // Non-breaking spaces (an editor's "empty" paragraph) count as spaces.
        $text = str_replace("\u{00A0}", ' ', html_entity_decode(strip_tags($html), \ENT_QUOTES | \ENT_HTML5, 'UTF-8'));
        $text = preg_replace('/[ \t]+\n/', "\n", $text) ?? $text;

        return trim(preg_replace("/\n{3,}/", "\n\n", $text) ?? $text);
    }

    /**
     * Text from a plain textarea (no editor, e.g. JavaScript off) as HTML:
     * escaped, paragraphs on blank lines, <br> on single newlines. Input
     * with any of an editor's tags in it is returned untouched.
     */
    public static function fromPlainText(string $text): string
    {
        if (1 === preg_match('#<('.implode('|', Format::Page->elements()).')\b[^>]*>#i', $text)) {
            return $text;
        }

        $paragraphs = array_filter(array_map(trim(...), preg_split('/\R\s*\R/', trim($text)) ?: []), static fn (string $p): bool => '' !== $p);

        return implode('', array_map(
            static fn (string $p): string => '<p>'.preg_replace('/\R/', '<br>', htmlspecialchars($p, \ENT_QUOTES | \ENT_HTML5, 'UTF-8')).'</p>',
            $paragraphs,
        ));
    }
}
