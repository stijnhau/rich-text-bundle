<?php

declare(strict_types=1);

namespace Stijnhau\RichTextBundle;

use Symfony\Component\HtmlSanitizer\HtmlSanitizerAction;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * The rules, in one place: what HTML each kind of text may hold and how
 * long it may be. assets/editor.js offers the same (a test compares them).
 */
enum Format: string
{
    /** What users write: messages, forum posts, profile texts. */
    case Post = 'post';

    /** What admins write: news, help, legal pages. A post, plus headings and links within the site. */
    case Page = 'page';

    /** Longest text accepted, in characters of sanitized HTML. */
    public const int POST_MAX_LENGTH = 20_000;
    public const int PAGE_MAX_LENGTH = 50_000;

    /**
     * How much is read at all, in bytes. The sanitizer silently cuts off
     * what's beyond this (after 20,000 by default), so it's far above the
     * longest text accepted: too long a text is refused, not shortened.
     */
    private const int MAX_INPUT_BYTES = 1_000_000;

    private const array POST_ELEMENTS = ['p', 'div', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'ul', 'ol', 'li', 'blockquote', 'a'];
    private const array HEADINGS = ['h2', 'h3', 'h4'];

    /** Dropped with everything in them: what's inside isn't text to keep. */
    private const array DROPPED = ['script', 'style', 'template', 'iframe', 'frame', 'object', 'embed', 'noscript', 'svg', 'math', 'head', 'title', 'textarea', 'select', 'button', 'img', 'video', 'audio'];

    public function maxLength(): int
    {
        return match ($this) {
            self::Post => self::POST_MAX_LENGTH,
            self::Page => self::PAGE_MAX_LENGTH,
        };
    }

    /** @return list<string> */
    public function elements(): array
    {
        return match ($this) {
            self::Post => self::POST_ELEMENTS,
            self::Page => [...self::POST_ELEMENTS, ...self::HEADINGS],
        };
    }

    public function sanitizerConfig(): HtmlSanitizerConfig
    {
        // Anything not listed (a <span> or <font> pasted text comes in) is
        // unwrapped, keeping its text.
        $config = (new HtmlSanitizerConfig())
            ->defaultAction(HtmlSanitizerAction::Block)
            ->withMaxInputLength(self::MAX_INPUT_BYTES)
            ->allowLinkSchemes(['http', 'https', 'mailto'])
            ->allowRelativeLinks(self::Page === $this);

        foreach ($this->elements() as $element) {
            $config = $config->allowElement($element, 'a' === $element ? ['href'] : []);
        }
        foreach (self::DROPPED as $element) {
            $config = $config->dropElement($element);
        }

        // Links don't pass on the page they were clicked from, or rank another site.
        return $config
            ->forceAttribute('a', 'rel', 'nofollow noopener noreferrer ugc')
            ->forceAttribute('a', 'target', '_blank');
    }
}
