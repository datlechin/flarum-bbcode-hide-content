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
use DOMElement;
use Flarum\Locale\TranslatorInterface;
use Flarum\Post\CommentPost;
use Flarum\User\User;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Query\Builder;
use Psr\Http\Message\ServerRequestInterface;
use WeakMap;

class HideContent
{
    /**
     * @var WeakMap<ServerRequestInterface, array<string, array<int, true>>>
     */
    protected WeakMap $postIds;

    public function __construct(
        protected TranslatorInterface $translator,
        protected ConnectionInterface $db
    ) {
        $this->postIds = new WeakMap();
    }

    public function from(User $viewer, mixed $context, string $xml, ?ServerRequestInterface $request = null): string
    {
        $hidden = array_filter(
            HideTag::cases(),
            fn (HideTag $tag) => str_contains($xml, "<$tag->value>") && ! $this->canSee($viewer, $tag, $context, $request)
        );

        if (! $hidden) {
            return $xml;
        }

        $dom = Xml::load($xml);

        // If the XML cannot be parsed, show nothing rather than risk showing hidden parts.
        if (! $dom) {
            return '<t></t>';
        }

        foreach ($hidden as $tag) {
            $message = $this->translator->trans(($viewer->isGuest() ? HideTag::Login : $tag)->messageKey());

            /** @var DOMElement $element */
            foreach (iterator_to_array($dom->getElementsByTagName($tag->value)) as $element) {
                $element->textContent = $message;
            }
        }

        return Xml::save($dom);
    }

    public function canSee(User $viewer, HideTag $tag, mixed $context, ?ServerRequestInterface $request = null): bool
    {
        if ($viewer->isGuest()) {
            return false;
        }

        if ($tag === HideTag::Login || ! $context instanceof CommentPost || $context->user_id === $viewer->id) {
            return true;
        }

        return match ($tag) {
            HideTag::Like => $viewer->hasPermission('post.bypassLikeRequirement') || $this->hasLiked($viewer, $context, $request),
            HideTag::Reply => $viewer->hasPermission('post.bypassReplyRequirement') || $this->hasReplied($viewer, $context, $request),
        };
    }

    // The relations are only there while flarum/likes and flarum/mentions are enabled.
    protected function hasLiked(User $viewer, CommentPost $post, ?ServerRequestInterface $request): bool
    {
        return $post->isRelation('likes') && $this->has('likes', $post, $request, $this->db->table('post_likes')
            ->join('posts', 'posts.id', '=', 'post_likes.post_id')
            ->where('post_likes.user_id', $viewer->id)
            ->select('post_likes.post_id as id'));
    }

    protected function hasReplied(User $viewer, CommentPost $post, ?ServerRequestInterface $request): bool
    {
        return $post->isRelation('mentionedBy')
            && ($this->hasMentioned($viewer, $post, $request) || $this->hasRepliedToFirstPost($viewer, $post, $request));
    }

    protected function hasMentioned(User $viewer, CommentPost $post, ?ServerRequestInterface $request): bool
    {
        return $this->has('mentions', $post, $request, $this->db->table('post_mentions_post')
            ->join('posts', 'posts.id', '=', 'post_mentions_post.mentions_post_id')
            ->join('posts as replies', 'replies.id', '=', 'post_mentions_post.post_id')
            ->where('replies.user_id', $viewer->id)
            ->select('post_mentions_post.mentions_post_id as id'));
    }

    /**
     * Any reply in the discussion counts for its first post, except deleted ones and those awaiting approval.
     */
    protected function hasRepliedToFirstPost(User $viewer, CommentPost $post, ?ServerRequestInterface $request): bool
    {
        return $this->has('discussion', $post, $request, $this->db->table('discussions')
            ->join('posts', 'posts.id', '=', 'discussions.first_post_id')
            ->join('posts as replies', 'replies.discussion_id', '=', 'discussions.id')
            ->whereColumn('replies.id', '!=', 'discussions.first_post_id')
            ->where('replies.user_id', $viewer->id)
            ->where('replies.type', CommentPost::$type)
            ->where('replies.is_private', false)
            ->whereNull('replies.hidden_at')
            ->distinct()
            ->select('posts.id as id'));
    }

    /**
     * Within a request, looks up the whole discussion at once, so that a page of posts takes one query.
     */
    protected function has(string $key, CommentPost $post, ?ServerRequestInterface $request, Builder $query): bool
    {
        if (! $request) {
            return $query->where('posts.id', $post->id)->exists();
        }

        $cached = $this->postIds[$request] ?? [];
        $key .= ':'.$post->discussion_id;

        if (! isset($cached[$key])) {
            $ids = $query->where('posts.discussion_id', $post->discussion_id)->pluck('id')->all();
            $cached[$key] = array_fill_keys(array_map(fn (mixed $id): int => is_numeric($id) ? (int) $id : 0, $ids), true);
            $this->postIds[$request] = $cached;
        }

        return isset($cached[$key][$post->id]);
    }
}
