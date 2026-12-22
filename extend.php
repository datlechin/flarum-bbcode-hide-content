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

use Datlechin\BBCodeHideContent\Formatter\ConfigureHideTags;
use Datlechin\BBCodeHideContent\Formatter\RenderHiddenContent;
use Datlechin\BBCodeHideContent\Formatter\UnparseHiddenContent;
use Flarum\Extend;

return [
    (new Extend\Frontend('forum'))
        ->js(__DIR__.'/js/dist/forum.js')
        ->css(__DIR__.'/less/forum.less'),

    (new Extend\Frontend('admin'))
        ->js(__DIR__.'/js/dist/admin.js'),

    new Extend\Locales(__DIR__.'/locale'),

    (new Extend\ServiceProvider)
        ->register(HideContentServiceProvider::class),

    (new Extend\Formatter)
        ->configure(ConfigureHideTags::class)
        ->render(RenderHiddenContent::class)
        ->unparse(UnparseHiddenContent::class),
];
