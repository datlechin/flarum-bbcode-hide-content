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
use s9e\TextFormatter\Utils;

class Xml
{
    public static function load(string $xml): ?DOMDocument
    {
        $dom = new DOMDocument();

        $previous = libxml_use_internal_errors(true);
        $loaded = $dom->loadXML($xml, LIBXML_COMPACT | LIBXML_PARSEHUGE);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $loaded && $dom->documentElement ? $dom : null;
    }

    /**
     * Written the way s9e writes it, so that the stored content stays searchable.
     */
    public static function save(DOMDocument $dom): string
    {
        return Utils::encodeUnicodeSupplementaryCharacters((string) $dom->saveXML($dom->documentElement));
    }
}
