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

use Flarum\Http\RequestUtil;
use Flarum\User\Guest;
use Psr\Http\Message\ServerRequestInterface;
use s9e\TextFormatter\Renderer;

class RenderHiddenContent
{
    public function __construct(
        protected HideContent $hideContent
    ) {
    }

    public function __invoke(Renderer $renderer, mixed $context, string $xml, ?ServerRequestInterface $request = null): string
    {
        $viewer = $request?->getAttribute('actorReference') ? RequestUtil::getActor($request) : new Guest();

        return $this->hideContent->from($viewer, $context, $xml, $request);
    }
}
