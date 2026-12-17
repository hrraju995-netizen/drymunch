<?php

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMNode;

class HtmlSanitizer
{
    private const ALLOWED_TAGS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'ul', 'ol', 'li', 'blockquote', 'a', 'img',
        'table', 'thead', 'tbody', 'tr', 'th', 'td',
        'span', 'div', 'hr', 'pre', 'code',
    ];

    private const STRIP_WITH_CONTENT = [
        'script', 'style', 'iframe', 'object', 'embed',
        'svg', 'form', 'input', 'textarea', 'select',
        'button', 'meta', 'link', 'base',
    ];

    private const ALLOWED_ATTRIBUTES = [
        'a' => ['href', 'title', 'target', 'rel'],
        'img' => ['src', 'alt', 'title', 'width', 'height'],
        'td' => ['colspan', 'rowspan'],
        'th' => ['colspan', 'rowspan', 'scope'],
        '*' => ['class'],
    ];

    public static function sanitize(?string $html): string
    {
        $raw = trim((string) $html);
        if ($raw === '') {
            return '';
        }

        if (!class_exists(DOMDocument::class)) {
            return strip_tags($raw, '<p><br><strong><b><em><i><ul><ol><li><a><h1><h2><h3><h4><h5><h6><blockquote>');
        }

        $prev = libxml_use_internal_errors(true);
        $doc = new DOMDocument('1.0', 'UTF-8');
        $wrapped = '<!DOCTYPE html><html><body><div id="__dm_root__">' . $raw . '</div></body></html>';
        $doc->loadHTML('<?xml encoding="utf-8" ?>' . $wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $root = $doc->getElementById('__dm_root__');
        if (!$root) {
            return '';
        }

        self::cleanNode($root);

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $doc->saveHTML($child);
        }

        return $out;
    }

    private static function cleanNode(DOMNode $node): void
    {
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child->nodeType === XML_COMMENT_NODE) {
                $node->removeChild($child);
                continue;
            }

            if ($child instanceof DOMElement) {
                $tag = strtolower($child->tagName);

                if (in_array($tag, self::STRIP_WITH_CONTENT, true)) {
                    $node->removeChild($child);
                    continue;
                }

                if (!in_array($tag, self::ALLOWED_TAGS, true)) {
                    self::cleanNode($child);
                    while ($child->firstChild) {
                        $node->insertBefore($child->firstChild, $child);
                    }
                    $node->removeChild($child);
                    continue;
                }

                $allowedAttrs = array_merge(
                    self::ALLOWED_ATTRIBUTES['*'],
                    self::ALLOWED_ATTRIBUTES[$tag] ?? []
                );

                $attrNames = [];
                foreach ($child->attributes as $attr) {
                    $attrNames[] = $attr->name;
                }

                foreach ($attrNames as $attrName) {
                    $lowerAttr = strtolower($attrName);
                    if (str_starts_with($lowerAttr, 'on') || $lowerAttr === 'style' || !in_array($lowerAttr, $allowedAttrs, true)) {
                        $child->removeAttribute($attrName);
                        continue;
                    }

                    $val = trim($child->getAttribute($attrName));
                    if ($lowerAttr === 'href') {
                        $safe = self::sanitizeHref($val, '');
                        if ($safe === '') {
                            $child->removeAttribute($attrName);
                        } else {
                            $child->setAttribute('href', $safe);
                        }
                    } elseif ($lowerAttr === 'src') {
                        $safe = self::sanitizeImageSrc($val);
                        if ($safe === '') {
                            $child->removeAttribute($attrName);
                        } else {
                            $child->setAttribute('src', $safe);
                        }
                    } elseif ($lowerAttr === 'target') {
                        if ($val === '_blank') {
                            $child->setAttribute('rel', 'noopener noreferrer');
                        } else {
                            $child->removeAttribute('target');
                        }
                    }
                }

                self::cleanNode($child);
            }
        }
    }

    public static function sanitizeHref(?string $href, string $fallback = '/'): string
    {
        $val = trim((string) $href);
        if ($val === '') {
            return $fallback;
        }

        if (str_starts_with($val, '//')) {
            return $fallback;
        }

        if (str_starts_with($val, '/') || str_starts_with($val, '#')) {
            return $val;
        }

        $decoded = html_entity_decode($val, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $normalized = preg_replace('/[\x00-\x20\x7F]+/', '', strtolower($decoded)) ?? '';

        if (
            str_starts_with($normalized, 'https://') ||
            str_starts_with($normalized, 'http://') ||
            str_starts_with($normalized, 'mailto:') ||
            str_starts_with($normalized, 'tel:')
        ) {
            return $val;
        }

        return $fallback;
    }

    public static function sanitizeImageSrc(?string $src): string
    {
        $val = trim((string) $src);
        if ($val === '' || str_starts_with($val, '//')) {
            return '';
        }
        if (str_starts_with($val, '/')) {
            return $val;
        }
        $lower = strtolower(preg_replace('/[\x00-\x20\x7F]+/', '', $val) ?? '');
        if (str_starts_with($lower, 'https://') || str_starts_with($lower, 'http://')) {
            return $val;
        }
        return '';
    }

    public static function isSafePublicUrl(string $url, bool $allowHttpInLocal = false): bool
    {
        $trimmed = trim($url);
        if ($trimmed === '' || !filter_var($trimmed, FILTER_VALIDATE_URL)) {
            return false;
        }

        $parts = parse_url($trimmed);
        if (!$parts || empty($parts['scheme']) || empty($parts['host'])) {
            return false;
        }

        $scheme = strtolower($parts['scheme']);
        if ($scheme !== 'https' && !($allowHttpInLocal && $scheme === 'http')) {
            return false;
        }

        $host = strtolower($parts['host']);
        if ($allowHttpInLocal && in_array($host, ['localhost', '127.0.0.1'], true)) {
            return true;
        }

        if (in_array($host, ['localhost', '127.0.0.1', '::1', '0.0.0.0'], true) || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            return false;
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
        }

        return true;
    }

    public static function neutralizeCsvCell(mixed $value): string
    {
        $str = (string) ($value ?? '');
        if ($str === '') {
            return '';
        }
        $first = $str[0];
        if (in_array($first, ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $str;
        }
        return $str;
    }
}
