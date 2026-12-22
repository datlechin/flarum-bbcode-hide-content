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

enum HideTag: string
{
    case Login = 'LOGIN';
    case Like = 'LIKE';
    case Reply = 'REPLY';

    public function className(): string
    {
        return 'bbcode-hide-content bbcode-hide-content--'.strtolower($this->value);
    }

    public function messageKey(): string
    {
        return 'datlechin-bbcode-hide-content.forum.post.'.strtolower($this->value).'_required_text';
    }
}
