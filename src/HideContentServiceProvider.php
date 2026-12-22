<?php

/*
 * This file is part of datlechin/flarum-bbcode-hide-content.
 *
 * Copyright (c) 2022 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Datlechin\BBCodeHideContent;

use Datlechin\BBCodeHideContent\Formatter\HideContent;
use Flarum\Foundation\AbstractServiceProvider;

class HideContentServiceProvider extends AbstractServiceProvider
{
    public function register(): void
    {
        // One instance, so that the lookups it saves per request are shared by every post it renders.
        $this->container->singleton(HideContent::class);
    }
}
