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

use Datlechin\BBCodeHideContent\HideTag;
use s9e\TextFormatter\Configurator;

class ConfigureHideTags
{
    public function __invoke(Configurator $configurator): void
    {
        foreach (HideTag::cases() as $tag) {
            $configurator->BBCodes->addCustom(
                "[{$tag->value}]{TEXT}[/{$tag->value}]",
                '<div class="'.$tag->className().'">{TEXT}</div>'
            );
        }
    }
}
