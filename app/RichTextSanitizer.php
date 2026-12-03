<?php

namespace App;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;

class RichTextSanitizer
{
    private const ALLOWED_TAGS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 'blockquote', 'ul', 'ol', 'li',
        'h2', 'h3', 'h4', 'a', 'img', 'hr', 'figure', 'figcaption', 'iframe', 'table', 'thead', 'tbody', 'tr', 'th', 'td',
    ];

    private const REMOVE_WITH_CONTENT = [
        'script', 'style', 'object', 'embed', 'svg', 'math', 'form', 'input',
        'button', 'textarea', 'select', 'video', 'audio', 'source', 'template',
    ];

    public function sanitize(?string $html): string
    {
        if (blank($html)) {
            return '';
        }

        if (! class_exists(DOMDocument::class)) {
            return nl2br(htmlspecialchars(strip_tags($html), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
        }

        $document = new DOMDocument('1.0', 'UTF-8');
        $previousErrorMode = libxml_use_internal_errors(true);
        $document->loadHTML(
            '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body><div id="rich-content">'.$html.'</div></body></html>',
            LIBXML_NONET | LIBXML_HTML_NODEFDTD,
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previousErrorMode);

        $root = (new DOMXPath($document))->query('//*[@id="rich-content"]')?->item(0);

        if (! $root instanceof DOMElement) {
            return '';
        }

        $this->sanitizeChildren($root);
        $output = '';

        foreach ($root->childNodes as $child) {
            $output .= $document->saveHTML($child);
        }

        return $output;
    }

    private function sanitizeChildren(DOMNode $parent): void
    {
        foreach (iterator_to_array($parent->childNodes) as $node) {
            if (! $node instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($node->tagName);

            if (in_array($tag, self::REMOVE_WITH_CONTENT, true)) {
                $parent->removeChild($node);

                continue;
            }

            if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                while ($node->firstChild) {
                    $parent->insertBefore($node->firstChild, $node);
                }
                $parent->removeChild($node);

                continue;
            }

            $this->sanitizeAttributes($node, $tag);
            $this->sanitizeChildren($node);
        }
    }

    private function sanitizeAttributes(DOMElement $element, string $tag): void
    {
        $allowedAttributes = match ($tag) {
            'a' => ['href', 'title', 'target'],
            'img' => ['src', 'alt', 'width', 'height', 'loading'],
            'iframe' => ['src', 'title', 'allow', 'loading', 'referrerpolicy', 'allowfullscreen'],
            'th', 'td' => ['colspan', 'rowspan'],
            default => [],
        };

        foreach (iterator_to_array($element->attributes) as $attribute) {
            if (! in_array(strtolower($attribute->name), $allowedAttributes, true)) {
                $element->removeAttribute($attribute->name);
            }
        }

        if ($tag === 'a') {
            $href = trim($element->getAttribute('href'));

            if (! $this->isSafeLink($href)) {
                $element->removeAttribute('href');
            }

            $scheme = strtolower((string) parse_url($href, PHP_URL_SCHEME));
            if ($element->getAttribute('target') === '_blank' || in_array($scheme, ['http', 'https'], true)) {
                $element->setAttribute('target', '_blank');
                $element->setAttribute('rel', 'noopener noreferrer');
            } else {
                $element->removeAttribute('target');
            }
        }

        if ($tag === 'img') {
            $src = trim($element->getAttribute('src'));

            if (! $this->isSafeImageSource($src)) {
                $element->parentNode?->removeChild($element);

                return;
            }

            $element->setAttribute('loading', 'lazy');
        }

        if ($tag === 'iframe') {
            $src = trim($element->getAttribute('src'));
            if (! preg_match('#^https://www\.youtube-nocookie\.com/embed/[A-Za-z0-9_-]{11}$#', $src)) {
                $element->parentNode?->removeChild($element);

                return;
            }

            $element->setAttribute('title', $element->getAttribute('title') ?: 'Video YouTube');
            $element->setAttribute('allow', 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share');
            $element->setAttribute('loading', 'lazy');
            $element->setAttribute('referrerpolicy', 'strict-origin-when-cross-origin');
            $element->setAttribute('allowfullscreen', '');
        }
    }

    private function isSafeLink(string $url): bool
    {
        if ($url === '' || str_starts_with($url, '//')) {
            return false;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        return $scheme === '' || in_array($scheme, ['http', 'https', 'mailto', 'tel'], true);
    }

    private function isSafeImageSource(string $url): bool
    {
        $path = rawurldecode((string) parse_url($url, PHP_URL_PATH));
        if (preg_match('#(?:^|/)\.\.(?:/|$)#', $path) === 1) {
            return false;
        }

        return str_starts_with($url, '/storage/') || str_starts_with($url, '/images/');
    }
}
