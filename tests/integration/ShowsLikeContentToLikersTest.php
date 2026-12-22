<?php

/*
 * This file is part of datlechin/flarum-bbcode-hide-content.
 *
 * Copyright (c) 2022 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Datlechin\BBCodeHideContent\Tests\integration;

use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\TestCase;
use Flarum\User\User;
use PHPUnit\Framework\Attributes\Test;

class ShowsLikeContentToLikersTest extends TestCase
{
    use RetrievesAuthorizedUsers;
    use WritesPosts;

    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('flarum-likes', 'datlechin-bbcode-hide-content');

        $this->prepareDatabase([
            User::class => [
                $this->normalUser(),
                ['id' => 3, 'username' => 'reader', 'email' => 'reader@machine.local', 'is_email_confirmed' => 1],
            ],
        ]);
    }

    #[Test]
    public function liking_the_post_shows_it_and_unliking_hides_it_again(): void
    {
        $post = $this->startDiscussion(2, '[LIKE]secret[/LIKE]')['post'];

        $this->assertStringContainsString('You must like this post to see this content.', $this->contentHtml($post, 3));

        $this->assertStringContainsString('secret', $this->like($post, 3, true));
        $this->assertStringContainsString('secret', $this->contentHtml($post, 3));

        $this->assertStringNotContainsString('secret', $this->like($post, 3, false));
        $this->assertStringNotContainsString('secret', $this->contentHtml($post, 3));
    }

    #[Test]
    public function the_author_sees_it_without_liking(): void
    {
        $post = $this->startDiscussion(2, '[LIKE]secret[/LIKE]')['post'];

        $this->assertStringContainsString('secret', $this->contentHtml($post, 2));
    }

    #[Test]
    public function the_bypass_permission_shows_it_without_liking(): void
    {
        $this->grant('post.bypassLikeRequirement');

        $post = $this->startDiscussion(2, '[LIKE]secret[/LIKE]')['post'];

        $this->assertStringContainsString('secret', $this->contentHtml($post, 3));
        $this->assertStringContainsString('secret', $this->contentHtml($post, 1));
    }

    #[Test]
    public function liking_another_post_does_not_show_it(): void
    {
        $first = $this->startDiscussion(2, '[LIKE]secret[/LIKE]');
        $reply = (int) $this->json($this->reply(2, $first['discussion'], 'Another post'))['data']['id'];

        $this->like($reply, 3, true);

        $this->assertStringNotContainsString('secret', $this->contentHtml($first['post'], 3));
    }

    #[Test]
    public function a_page_of_posts_looks_up_likes_once(): void
    {
        $discussion = $this->startDiscussion(2, '[LIKE]secret 1[/LIKE]')['discussion'];
        $replies = [];

        foreach (range(2, 8) as $number) {
            $replies[] = $this->json($this->reply(2, $discussion, "[LIKE]secret {$number}[/LIKE]"))['data']['id'];
        }

        $this->like((int) $replies[2], 3, true);

        $response = $this->send($this->request('GET', '/api/posts', [
            'authenticatedAs' => 3,
            'queryParams' => ['filter' => ['discussion' => $discussion]],
        ]));

        $shown = array_filter(
            $this->json($response)['data'],
            fn (array $post) => str_contains($post['attributes']['contentHtml'], 'secret')
        );

        $this->assertSame([$replies[2]], array_values(array_column($shown, 'id')));
    }

    private function like(int $postId, int $userId, bool $liked): string
    {
        $response = $this->send($this->request('PATCH', "/api/posts/$postId", [
            'authenticatedAs' => $userId,
            'json' => ['data' => ['type' => 'posts', 'id' => (string) $postId, 'attributes' => ['isLiked' => $liked]]],
        ]));

        $this->assertSame(200, $response->getStatusCode(), (string) $response->getBody());

        return $this->json($response)['data']['attributes']['contentHtml'];
    }
}
