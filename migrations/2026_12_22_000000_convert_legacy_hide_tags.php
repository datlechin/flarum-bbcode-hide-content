<?php

/*
 * This file is part of datlechin/flarum-bbcode-hide-content.
 *
 * Copyright (c) 2022 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

use Datlechin\BBCodeHideContent\Formatter\ConvertLegacyTags;
use Illuminate\Database\Query\Builder as Query;
use Illuminate\Database\Schema\Builder;

return [
    'up' => function (Builder $schema) {
        $db = $schema->getConnection();
        $convert = new ConvertLegacyTags();

        $db->table('posts')
            ->select('id', 'content')
            ->where('type', 'comment')
            ->where(fn (Query $query) => $query
                ->whereLike('content', '%[LOGIN]%')
                ->orWhereLike('content', '%[LIKE]%')
                ->orWhereLike('content', '%[REPLY]%'))
            ->chunkById(100, function ($posts) use ($db, $convert) {
                foreach ($posts as $post) {
                    $content = $convert($post->content);

                    if ($content !== $post->content) {
                        $db->table('posts')->where('id', $post->id)->update(['content' => $content]);
                    }
                }
            });
    },

    'down' => function (Builder $schema) {
        //
    },
];
