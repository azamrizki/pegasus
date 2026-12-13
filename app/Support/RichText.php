<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Cleans the HTML of the rich text editor (EditorElement) before it is stored or shown. The editor output is
 * untrusted: the allow-list holds exactly what its toolbar can produce (paragraphs, line breaks, bold, italic,
 * underline, strike, headings 2 and 3, lists, blockquote, inline code, code blocks, links and horizontal rules).
 * Links keep only `href` with http, https or mailto and always get `rel="noopener noreferrer"`. Plain text
 * wrappers (div, span, h1, tables, ...) are unwrapped so their text stays; every other element is dropped with
 * its content, and every other attribute (event handlers, `style`, `class`) is removed.
 */
class RichText
{
    /**
     * The elements the editor produces, with the attributes each may keep.
     *
     * @var array<string, list<string>>
     */
    private const ELEMENTS = [
        'p' => [],
        'br' => [],
        'strong' => [],
        'em' => [],
        'u' => [],
        's' => [],
        'h2' => [],
        'h3' => [],
        'ul' => [],
        'ol' => [],
        'li' => [],
        'blockquote' => [],
        'code' => [],
        'pre' => [],
        'a' => ['href'],
        'hr' => [],
    ];

    /**
     * Plain text wrappers outside the allow-list: they are unwrapped and their text stays. Every other element
     * (scripts, styles, embedded documents, media, form controls) is dropped with its content.
     *
     * @var list<string>
     */
    private const UNWRAPPED = [
        'div', 'span', 'section', 'article', 'header', 'footer', 'main', 'aside', 'figure', 'figcaption', 'center',
        'font', 'h1', 'h4', 'h5', 'h6', 'b', 'i', 'del', 'ins', 'strike', 'mark', 'small', 'sub', 'sup', 'abbr',
        'cite', 'q', 'time', 'kbd', 'samp', 'var', 'label', 'dl', 'dt', 'dd', 'table', 'caption', 'thead', 'tbody',
        'tfoot', 'tr', 'th', 'td',
    ];

    /**
     * The link schemes a `href` may use.
     *
     * @var list<string>
     */
    private const LINK_SCHEMES = ['http', 'https', 'mailto'];

    /**
     * The sanitizer, built once per process.
     */
    private static ?HtmlSanitizer $sanitizer = null;

    /**
     * Clean untrusted editor HTML down to the allow-list; an empty document becomes ''.
     */
    public static function sanitize(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $clean = self::sanitizer()->sanitize($html);

        return self::isEmpty($clean) ? '' : $clean;
    }

    /**
     * Whether the HTML has no text a reader would see (only tags, whitespace or non-breaking spaces).
     */
    public static function isEmpty(?string $html): bool
    {
        if ($html === null) {
            return true;
        }

        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return preg_replace('/[\s\x{00A0}\x{200B}\x{FEFF}]+/u', '', $text) === '';
    }

    /**
     * The sanitizer configured with the editor's allow-list.
     */
    private static function sanitizer(): HtmlSanitizer
    {
        if (self::$sanitizer !== null) {
            return self::$sanitizer;
        }

        $config = (new HtmlSanitizerConfig)
            ->allowLinkSchemes(self::LINK_SCHEMES)
            ->allowRelativeLinks(false)
            ->forceAttribute('a', 'rel', 'noopener noreferrer')
            ->withMaxInputLength(-1);

        foreach (self::ELEMENTS as $element => $attributes) {
            $config = $config->allowElement($element, $attributes);
        }

        foreach (self::UNWRAPPED as $element) {
            $config = $config->blockElement($element);
        }

        return self::$sanitizer = new HtmlSanitizer($config);
    }
}
