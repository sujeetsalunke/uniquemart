<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

class EmailHtmlSanitizer
{
    private const TAGS = ['html', 'head', 'body', 'title', 'meta', 'table', 'thead', 'tbody', 'tfoot', 'tr', 'td', 'th', 'div', 'span', 'p', 'br', 'hr', 'strong', 'b', 'em', 'i', 'u', 'ul', 'ol', 'li', 'h1', 'h2', 'h3', 'h4', 'blockquote', 'a'];

    private const ATTRIBUTES = ['title', 'lang', 'charset', 'colspan', 'rowspan', 'width', 'height', 'align', 'valign', 'cellpadding', 'cellspacing', 'role', 'style'];

    private const CSS_PROPERTIES = ['background-color', 'color', 'font-family', 'font-size', 'font-weight', 'font-style', 'line-height', 'text-align', 'text-decoration', 'vertical-align', 'width', 'max-width', 'height', 'padding', 'padding-top', 'padding-bottom', 'padding-left', 'padding-right', 'margin', 'margin-top', 'margin-bottom', 'margin-left', 'margin-right', 'border', 'border-color', 'border-width', 'border-style', 'border-top', 'border-bottom', 'border-collapse'];

    public static function clean(string $html): string
    {
        if (! preg_match('/<\/?[a-z][^>]*>/i', $html)) {
            return $html;
        }

        $fullDocument = (bool) preg_match('/<(?:!doctype\s+html|html\b)/i', $html);
        $document = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        try {
            $document->loadHTML('<?xml encoding="UTF-8">'.($fullDocument ? $html : '<html><body>'.$html.'</body></html>'), LIBXML_NONET);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
        self::cleanNode($document);
        if ($fullDocument && $document->documentElement) {
            return self::restoreLinkVariables('<!doctype html>'.$document->saveHTML($document->documentElement));
        }

        $body = $document->getElementsByTagName('body')->item(0);
        $result = '';
        if ($body) {
            foreach ($body->childNodes as $child) {
                $result .= $document->saveHTML($child);
            }
        }

        return self::restoreLinkVariables($result);
    }

    private static function restoreLinkVariables(string $html): string
    {
        // DOMDocument URL-encodes braces in href attributes during serialization.
        return preg_replace('~href="%7B%7B([a-z_]+)%7D%7D"~i', 'href="{{$1}}"', $html);
    }

    private static function cleanNode(DOMNode $node): void
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if (! $child instanceof DOMElement) {
                if (! $child instanceof \DOMText) {
                    $node->removeChild($child);
                }
                continue;
            }
            $tag = strtolower($child->tagName);
            if (! in_array($tag, self::TAGS, true)) {
                $node->removeChild($child);
                continue;
            }
            foreach (iterator_to_array($child->attributes) as $attribute) {
                $name = strtolower($attribute->name);
                $value = $attribute->value;
                if ($name === 'href' && $tag === 'a') {
                    if (! preg_match('~^(?:https?://[^\s\x00-\x1f]+|mailto:[^\s\x00-\x1f]+|\{\{[a-z_]+\}\})$~i', $value)) {
                        $child->removeAttribute($attribute->name);
                    }
                } elseif ($name === 'style') {
                    $style = self::cleanStyle($value);
                    $style === '' ? $child->removeAttribute($attribute->name) : $child->setAttribute('style', $style);
                } elseif (! in_array($name, self::ATTRIBUTES, true)) {
                    $child->removeAttribute($attribute->name);
                }
            }
            self::cleanNode($child);
        }
    }

    private static function cleanStyle(string $style): string
    {
        $declarations = [];
        foreach (explode(';', $style) as $declaration) {
            $parts = explode(':', $declaration, 2);
            if (count($parts) !== 2) {
                continue;
            }
            [$property, $value] = array_map('trim', $parts);
            $property = strtolower($property);
            if (in_array($property, self::CSS_PROPERTIES, true) && preg_match('/^[a-z0-9#%,. \-]+$/i', $value)) {
                $declarations[] = $property.':'.$value;
            }
        }

        return implode(';', $declarations);
    }
}
