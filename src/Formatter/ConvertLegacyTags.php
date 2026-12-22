<?php

/*
 * This file is part of datlechin/flarum-bbcode-hide-content.
 *
 * Copyright (c) 2022 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Datlechin\BBCodeHideContent\Formatter;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;
use DOMXPath;

/**
 * Turns the literal [LOGIN]...[/LOGIN] text of posts written before the tags
 * were registered with the formatter into the tags themselves.
 */
class ConvertLegacyTags
{
    private const MARKER = '\[(\/?)(LOGIN|LIKE|REPLY)\]';

    public function __invoke(string $xml): string
    {
        if (! preg_match('/'.self::MARKER.'/i', $xml)) {
            return $xml;
        }

        $dom = Xml::load((string) preg_replace('#^<t>(.*)</t>$#s', '<r>$1</r>', $xml));

        if (! $dom) {
            return $xml;
        }

        $pairs = $this->pair($this->markers($dom));

        if (! $pairs) {
            return $xml;
        }

        foreach ($pairs as [$open, $close, $name]) {
            $this->wrap($dom, $open, $close, $name);
        }

        return Xml::save($dom);
    }

    /**
     * Splits each marker into a text node of its own, leaving markers that
     * are already tags and those in code alone.
     *
     * @return list<array{DOMText, string, bool}>
     */
    private function markers(DOMDocument $dom): array
    {
        $markers = [];
        $nodes = (new DOMXPath($dom))->query('//text()[not(ancestor::s or ancestor::e or ancestor::i or ancestor::C or ancestor::CODE)]');

        foreach ($nodes ?: [] as $node) {
            if (! $node instanceof DOMText || ! $node->parentNode || ! preg_match('/'.self::MARKER.'/i', $node->data)) {
                continue;
            }

            $parts = preg_split('/(\[\/?(?:LOGIN|LIKE|REPLY)\])/i', $node->data, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) ?: [];

            foreach ($parts as $part) {
                $text = $dom->createTextNode($part);
                $node->parentNode->insertBefore($text, $node);

                if (preg_match('/^'.self::MARKER.'$/i', $part, $match)) {
                    $markers[] = [$text, strtoupper($match[2]), $match[1] === '/'];
                }
            }

            $node->parentNode->removeChild($node);
        }

        return $markers;
    }

    /**
     * @param list<array{DOMText, string, bool}> $markers
     * @return list<array{DOMText, DOMText, string}> innermost first
     */
    private function pair(array $markers): array
    {
        $open = [];
        $pairs = [];

        foreach ($markers as [$node, $name, $closing]) {
            if (! $closing) {
                $open[] = [$node, $name];

                continue;
            }

            for ($i = count($open) - 1; $i >= 0; $i--) {
                if ($open[$i][1] === $name) {
                    $pairs[] = [$open[$i][0], $node, $name];
                    array_splice($open, $i);

                    break;
                }
            }
        }

        return $pairs;
    }

    /**
     * Wraps everything from the opening marker to the closing one in the tag.
     * When the markers are in different paragraphs, the whole paragraphs go in.
     */
    private function wrap(DOMDocument $dom, DOMText $open, DOMText $close, string $name): void
    {
        $parent = $this->commonAncestor($dom, $open, $close);
        $first = $this->childOf($parent, $open);
        $last = $this->childOf($parent, $close);

        $tag = $dom->createElement($name);
        $parent->insertBefore($tag, $first);

        for ($node = $first; $node; $node = $next) {
            $next = $node->nextSibling;
            $tag->appendChild($node);

            if ($node->isSameNode($last)) {
                break;
            }
        }

        $this->enclose($dom, $open, 's');
        $this->enclose($dom, $close, 'e');
        $this->liftOutOfParagraph($dom, $tag);
    }

    /**
     * The tag renders as a block, so a paragraph around it is split the way s9e splits it.
     */
    private function liftOutOfParagraph(DOMDocument $dom, DOMElement $tag): void
    {
        $paragraph = $tag->parentNode;

        if (! $paragraph instanceof DOMElement || $paragraph->nodeName !== 'p' || ! $paragraph->parentNode) {
            return;
        }

        $inner = $dom->createElement('p');

        while ($tag->firstChild) {
            $inner->appendChild($tag->firstChild);
        }

        $tag->appendChild($inner);

        $before = $dom->createElement('p');

        while ($paragraph->firstChild && ! $paragraph->firstChild->isSameNode($tag)) {
            $before->appendChild($paragraph->firstChild);
        }

        if ($before->hasChildNodes()) {
            $paragraph->parentNode->insertBefore($before, $paragraph);
        }

        $paragraph->parentNode->insertBefore($tag, $paragraph);

        if (! $paragraph->hasChildNodes()) {
            $paragraph->parentNode->removeChild($paragraph);
        }
    }

    private function commonAncestor(DOMDocument $dom, DOMNode $a, DOMNode $b): DOMNode
    {
        for ($ancestor = $a->parentNode; $ancestor; $ancestor = $ancestor->parentNode) {
            for ($node = $b->parentNode; $node; $node = $node->parentNode) {
                if ($node->isSameNode($ancestor)) {
                    return $ancestor;
                }
            }
        }

        return $dom;
    }

    private function childOf(DOMNode $parent, DOMNode $node): DOMNode
    {
        while ($node->parentNode && ! $node->parentNode->isSameNode($parent)) {
            $node = $node->parentNode;
        }

        return $node;
    }

    private function enclose(DOMDocument $dom, DOMText $marker, string $name): void
    {
        $element = $dom->createElement($name);
        $marker->parentNode?->replaceChild($element, $marker);
        $element->appendChild($marker);
    }
}
