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

use Flarum\User\User;

class UnparseHiddenContent
{
    public function __construct(
        protected HideContent $hideContent
    ) {
    }

    /**
     * Without a viewer the source is being edited, so it is left whole.
     */
    public function __invoke(mixed $context, string $xml, ?User $viewer = null): string
    {
        return $viewer ? $this->hideContent->from($viewer, $context, $xml) : $xml;
    }
}
