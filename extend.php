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
use Flarum\Api\Endpoint;
use Flarum\Api\Resource\PostResource;
use Flarum\Api\Schema\Relationship\ToMany;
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

    (new Extend\Conditional)
        ->whenExtensionEnabled('flarum-mentions', fn () => [
            // A reply returns the first post and the posts it mentions, so their [REPLY] content shows without a reload.
            (new Extend\ApiResource(PostResource::class))
                ->field('mentionsPosts', fn (ToMany $field) => $field->includable())
                ->endpoint(Endpoint\Create::class, fn (Endpoint\Create $endpoint) => $endpoint->addDefaultInclude(['mentionsPosts', 'discussion.firstPost'])),
        ]),
];
