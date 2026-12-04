<?php

namespace App\Modules\Core\Application\Services;

use DOMDocument;
use DOMElement;
use DOMNode;

class AnnouncementBodySanitizer
{
    private const ALLOWED_TAGS = ['a', 'b', 'blockquote', 'br', 'em', 'i', 'li', 'ol', 'p', 'span', 'strong', 'u', 'ul'];

    private const DROP_CONTENT_TAGS = ['embed', 'iframe', 'object', 'script', 'style', 'svg'];

    public function sanitize(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        if (! preg_match('/<\s*[a-z][^>]*>/i', $html)) {
            return nl2br(htmlspecialchars($html, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
        }

        $previousErrorMode = libxml_use_internal_errors(true);
        $document = new DOMDocument('1.0', 'UTF-8');
        $document->loadHTML('<?xml encoding="UTF-8"><div id="announcement-body-root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previousErrorMode);

        $root = $document->getElementsByTagName('div')->item(0);
        if (! $root instanceof DOMElement) {
            return htmlspecialchars($html, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }

        $this->sanitizeChildren($root);

        $safeHtml = '';
        foreach ($root->childNodes as $child) {
            $safeHtml .= $document->saveHTML($child);
        }

        return $safeHtml;
    }

    private function sanitizeChildren(DOMNode $parent): void
    {
        foreach (iterator_to_array($parent->childNodes) as $child) {
            if (! $child instanceof DOMElement) {
                if ($child->nodeType !== XML_TEXT_NODE) {
                    $parent->removeChild($child);
                }

                continue;
            }

            $tag = strtolower($child->tagName);
            if (in_array($tag, self::DROP_CONTENT_TAGS, true)) {
                $parent->removeChild($child);
                continue;
            }

            if ($tag === 'font') {
                $fontColor = $this->sanitizeColorValue($child->getAttribute('color'));
                $fontStyle = $this->sanitizeColorStyle($child->getAttribute('style'));
                $replacement = $child->ownerDocument->createElement('span');
                while ($child->firstChild) {
                    $replacement->appendChild($child->firstChild);
                }
                if ($fontStyle !== '') {
                    $replacement->setAttribute('style', $fontStyle);
                }
                if ($fontColor !== '' && ! preg_match('/(?:^|;)\s*color\s*:/i', $fontStyle)) {
                    $replacement->setAttribute('style', trim($replacement->getAttribute('style').'; color: '.$fontColor, '; '));
                }
                $parent->replaceChild($replacement, $child);
                $child = $replacement;
                $tag = 'span';
            }

            $this->sanitizeChildren($child);

            if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                while ($child->firstChild) {
                    $parent->insertBefore($child->firstChild, $child);
                }
                $parent->removeChild($child);
                continue;
            }

            $href = $tag === 'a' ? $child->getAttribute('href') : null;
            $style = $tag === 'span' ? $child->getAttribute('style') : '';
            while ($child->attributes->length > 0) {
                $child->removeAttributeNode($child->attributes->item(0));
            }

            if ($tag === 'a' && $href !== null && $this->isSafeLink($href)) {
                $child->setAttribute('href', $href);
                $child->setAttribute('rel', 'noopener noreferrer');
            }

            $safeStyle = $this->sanitizeColorStyle($style);
            if ($tag === 'span' && $safeStyle !== '') {
                $child->setAttribute('style', $safeStyle);
            }
        }
    }

    private function sanitizeColorStyle(string $style): string
    {
        $safeDeclarations = [];
        foreach (explode(';', $style) as $declaration) {
            [$property, $value] = array_pad(explode(':', $declaration, 2), 2, '');
            $property = strtolower(trim($property));
            $value = strtolower(trim($value));

            if (! in_array($property, ['color', 'background-color'], true) || ! $this->isSafeColor($value)) {
                continue;
            }

            $safeDeclarations[] = $property.': '.$value;
        }

        return implode('; ', $safeDeclarations);
    }

    private function isSafeColor(string $value): bool
    {
        return preg_match('/\A#(?:[0-9a-f]{3}|[0-9a-f]{4}|[0-9a-f]{6}|[0-9a-f]{8})\z/i', $value) === 1
            || preg_match('/\Argb\(\s*(?:\d{1,3}%?\s*,\s*){2}\d{1,3}%?\s*\)\z/i', $value) === 1
            || preg_match('/\Argba\(\s*(?:\d{1,3}%?\s*,\s*){3}(?:0|1|0?\.\d+)\s*\)\z/i', $value) === 1
            || in_array($value, ['black', 'white', 'red', 'green', 'blue', 'yellow', 'orange', 'purple', 'pink', 'gray', 'grey', 'navy', 'teal'], true);
    }

    private function sanitizeColorValue(string $value): string
    {
        $value = strtolower(trim($value));

        return $this->isSafeColor($value) ? $value : '';
    }

    private function isSafeLink(string $href): bool
    {
        $href = trim($href);
        if ($href === '' || str_starts_with($href, '//')) {
            return false;
        }

        if (str_starts_with($href, '/') || str_starts_with($href, '#')) {
            return true;
        }

        return in_array(strtolower((string) parse_url($href, PHP_URL_SCHEME)), ['http', 'https', 'mailto'], true);
    }
}
