<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Allowlist sanitizer for the rich-text body of public article submissions.
 *
 * Keeps only basic structure (paragraphs, two heading levels, lists, quotes,
 * bold/italic/underline). Every attribute is dropped, so no links, styles,
 * classes or event handlers survive; links go in the separate Links fields.
 */
final class SubmissionHtml
{
    private const BLOCK = ['p', 'h2', 'h3', 'ul', 'ol', 'blockquote'];

    private const INLINE = ['strong', 'em', 'u', 'br', 'li'];

    private const RENAME = ['b' => 'strong', 'i' => 'em', 'div' => 'p', 'h1' => 'h2', 'h4' => 'h3', 'h5' => 'h3', 'h6' => 'h3'];

    /** Removed together with everything inside them. */
    private const DROP = [
        'script', 'style', 'iframe', 'object', 'embed', 'noscript', 'template', 'svg', 'math', 'head', 'title',
        'meta', 'link', 'img', 'picture', 'video', 'audio', 'canvas', 'form', 'input', 'button', 'select', 'textarea',
    ];

    public static function clean(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        $doc = new \DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><body><div>'.$html.'</div></body>', LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $doc->getElementsByTagName('body')->item(0)?->firstChild;

        return $root ? self::renderTopLevel($root) : '';
    }

    /**
     * Normalises what the form (or any other client) sent: rich-editor HTML is
     * sanitized; plain text becomes paragraphs split on blank lines.
     */
    public static function fromInput(string $input): string
    {
        return self::isHtml($input) ? self::clean($input) : self::fromPlainText(plain_text($input));
    }

    /** Plain text → escaped paragraphs (blank line = new paragraph, single newline = <br>). */
    public static function fromPlainText(string $text): string
    {
        return collect(preg_split('/\R{2,}/', trim($text)))
            ->filter(fn (string $paragraph) => trim($paragraph) !== '')
            ->map(fn (string $paragraph) => '<p>'.nl2br(e(trim($paragraph)), false).'</p>')
            ->implode('');
    }

    /** Readable text with a space wherever a tag was, so words never run together. */
    public static function text(string $html): string
    {
        $text = html_entity_decode(strip_tags(preg_replace('/<[^>]*>/', ' $0 ', $html) ?? $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/[\s\x{00A0}]+/u', ' ', $text) ?? $text);
    }

    /** Whether a stored body was written in the rich editor (older ones are plain text). */
    public static function isHtml(string $body): bool
    {
        return (bool) preg_match('/<(p|h2|h3|ul|ol|blockquote|strong|em|u|br)\b/i', $body);
    }

    /**
     * Top level only holds blocks: loose text and inline tags are gathered
     * into paragraphs, and unknown wrappers (span, section…) are flattened.
     */
    private static function renderTopLevel(\DOMNode $parent): string
    {
        $out = '';
        $inline = '';

        $flush = function () use (&$out, &$inline): void {
            if (trim(str_replace('<br>', '', $inline)) !== '') {
                $out .= '<p>'.trim($inline).'</p>';
            }
            $inline = '';
        };

        foreach ($parent->childNodes as $node) {
            $tag = self::tagOf($node);

            if ($tag !== null && in_array($tag, self::BLOCK, true)) {
                $flush();
                $out .= self::renderBlock($node, $tag);
            } elseif ($node instanceof \DOMElement && $tag === null && ! in_array(strtolower($node->nodeName), self::DROP, true) && self::containsBlock($node)) {
                // Unknown wrapper: its children may contain blocks.
                $flush();
                $out .= self::renderTopLevel($node);
            } else {
                $inline .= self::render($node);
            }
        }

        $flush();

        return $out;
    }

    private static function renderBlock(\DOMNode $node, string $tag): string
    {
        $inner = trim(self::renderChildren($node));

        if (trim(str_replace('<br>', '', $inner)) === '') {
            return '';
        }

        return "<{$tag}>{$inner}</{$tag}>";
    }

    private static function render(\DOMNode $node): string
    {
        if ($node instanceof \DOMText) {
            return htmlspecialchars((string) $node->nodeValue, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        if (! $node instanceof \DOMElement) {
            return '';
        }

        $name = strtolower($node->nodeName);
        if (in_array($name, self::DROP, true)) {
            return '';
        }

        $tag = self::tagOf($node);

        if ($tag === 'br') {
            return '<br>';
        }

        $inner = self::renderChildren($node);

        if ($tag === null) {
            return $inner;
        }

        // Blocks nested inside inline content are flattened to their text.
        if (in_array($tag, self::BLOCK, true) && ! in_array($tag, ['ul', 'ol'], true)) {
            return $inner.' ';
        }

        return "<{$tag}>{$inner}</{$tag}>";
    }

    private static function renderChildren(\DOMNode $node): string
    {
        $html = '';
        foreach ($node->childNodes as $child) {
            $html .= self::render($child);
        }

        return $html;
    }

    private static function containsBlock(\DOMElement $element): bool
    {
        foreach ($element->getElementsByTagName('*') as $descendant) {
            if (in_array(self::tagOf($descendant), self::BLOCK, true)) {
                return true;
            }
        }

        return false;
    }

    private static function tagOf(\DOMNode $node): ?string
    {
        if (! $node instanceof \DOMElement) {
            return null;
        }

        $name = strtolower($node->nodeName);
        $name = self::RENAME[$name] ?? $name;

        return in_array($name, [...self::BLOCK, ...self::INLINE], true) ? $name : null;
    }
}
