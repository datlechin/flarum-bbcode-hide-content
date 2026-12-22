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

class ShowsReplyContentToRepliersTest extends TestCase
{
    use RetrievesAuthorizedUsers;
    use WritesPosts;

    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('flarum-mentions', 'datlechin-bbcode-hide-content');

        $this->prepareDatabase([
            User::class => [
                $this->normalUser(),
                ['id' => 3, 'username' => 'reader', 'email' => 'reader@machine.local', 'is_email_confirmed' => 1],
                ['id' => 4, 'username' => 'lurker', 'email' => 'lurker@machine.local', 'is_email_confirmed' => 1],
            ],
        ]);
    }

    #[Test]
    public function replying_to_the_post_shows_it(): void
    {
        $first = $this->startDiscussion(2, '[REPLY]secret[/REPLY]');

        $this->assertStringContainsString('You must reply to this post to see this content.', $this->contentHtml($first['post'], 3));

        $this->reply(3, $first['discussion'], "@\"normal\"#p{$first['post']} Thanks");

        $this->assertStringContainsString('secret', $this->contentHtml($first['post'], 3));
    }

    #[Test]
    public function the_reply_comes_back_with_the_post_it_shows(): void
    {
        $first = $this->startDiscussion(2, '[REPLY]secret[/REPLY]');

        $response = $this->reply(3, $first['discussion'], "@\"normal\"#p{$first['post']} Thanks");

        $mentioned = array_values(array_filter(
            $this->json($response)['included'],
            fn (array $resource) => $resource['type'] === 'posts' && $resource['id'] === (string) $first['post']
        ));

        $this->assertStringContainsString('secret', $mentioned[0]['attributes']['contentHtml']);
    }

    #[Test]
    public function any_reply_in_the_discussion_shows_it_in_the_first_post(): void
    {
        $first = $this->startDiscussion(2, '[REPLY]secret[/REPLY]');

        $response = $this->reply(3, $first['discussion'], 'Thanks');

        $firstPost = array_values(array_filter(
            $this->json($response)['included'],
            fn (array $resource) => $resource['type'] === 'posts' && $resource['id'] === (string) $first['post']
        ));

        $this->assertStringContainsString('secret', $firstPost[0]['attributes']['contentHtml']);
        $this->assertStringContainsString('secret', $this->contentHtml($first['post'], 3));
        $this->assertStringNotContainsString('secret', $this->contentHtml($first['post'], 4));
    }

    #[Test]
    public function a_deleted_reply_does_not_show_it(): void
    {
        $first = $this->startDiscussion(2, '[REPLY]secret[/REPLY]');
        $reply = $this->json($this->reply(3, $first['discussion'], 'Thanks'))['data']['id'];

        $response = $this->send($this->request('PATCH', "/api/posts/$reply", [
            'authenticatedAs' => 1,
            'json' => ['data' => ['type' => 'posts', 'id' => $reply, 'attributes' => ['isHidden' => true]]],
        ]));

        $this->assertSame(200, $response->getStatusCode(), (string) $response->getBody());
        $this->assertStringNotContainsString('secret', $this->contentHtml($first['post'], 3));
    }

    #[Test]
    public function a_later_post_needs_a_reply_that_mentions_it(): void
    {
        $first = $this->startDiscussion(2, 'Hello');
        $later = (int) $this->json($this->reply(2, $first['discussion'], '[REPLY]secret[/REPLY]'))['data']['id'];

        $this->reply(3, $first['discussion'], 'Thanks');

        $this->assertStringNotContainsString('secret', $this->contentHtml($later, 3));

        $this->reply(3, $first['discussion'], "@\"normal\"#p$later Thanks");

        $this->assertStringContainsString('secret', $this->contentHtml($later, 3));
    }

    #[Test]
    public function the_author_sees_it_without_replying(): void
    {
        $post = $this->startDiscussion(2, '[REPLY]secret[/REPLY]')['post'];

        $this->assertStringContainsString('secret', $this->contentHtml($post, 2));
    }

    #[Test]
    public function the_bypass_permission_shows_it_without_replying(): void
    {
        $this->grant('post.bypassReplyRequirement');

        $post = $this->startDiscussion(2, '[REPLY]secret[/REPLY]')['post'];

        $this->assertStringContainsString('secret', $this->contentHtml($post, 3));
    }
}
