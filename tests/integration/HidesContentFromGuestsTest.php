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
use PHPUnit\Framework\Attributes\TestWith;

class HidesContentFromGuestsTest extends TestCase
{
    use RetrievesAuthorizedUsers;
    use WritesPosts;

    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('datlechin-bbcode-hide-content');

        $this->prepareDatabase([
            User::class => [
                $this->normalUser(),
                ['id' => 3, 'username' => 'reader', 'email' => 'reader@machine.local', 'is_email_confirmed' => 1],
            ],
        ]);
    }

    #[Test]
    #[TestWith(['[LOGIN]secret[/LOGIN]'])]
    #[TestWith(['[LIKE]secret[/LIKE]'])]
    #[TestWith(['[REPLY]secret[/REPLY]'])]
    #[TestWith(['[login]secret[/login]'])]
    #[TestWith(['[LOGIN foo=bar]secret[/LOGIN]'])]
    public function a_guest_gets_the_login_message_instead(string $content): void
    {
        $post = $this->startDiscussion(2, "Before $content after")['post'];

        $html = $this->contentHtml($post);

        $this->assertStringNotContainsString('secret', $html);
        $this->assertStringContainsString('You must be logged in to see this content.', $html);
        $this->assertStringContainsString('Before', $html);
        $this->assertStringContainsString('after', $html);
    }

    #[Test]
    public function a_member_sees_login_content(): void
    {
        $post = $this->startDiscussion(2, '[LOGIN]secret[/LOGIN]')['post'];

        $this->assertStringContainsString('<div class="bbcode-hide-content bbcode-hide-content--login">secret</div>', $this->contentHtml($post, 3));
    }

    #[Test]
    public function nested_tags_hide_what_either_hides(): void
    {
        $post = $this->startDiscussion(2, '[LOGIN]open [LIKE]secret[/LIKE][/LOGIN]')['post'];

        $html = $this->contentHtml($post, 3);

        $this->assertStringContainsString('open', $html);
        $this->assertStringNotContainsString('secret', $html);
    }

    #[Test]
    public function the_discussion_page_sent_to_guests_and_crawlers_leaves_it_out(): void
    {
        $discussion = $this->startDiscussion(2, 'Before [LOGIN]secret[/LOGIN] after')['discussion'];

        $response = $this->send($this->request('GET', "/d/$discussion"));
        $page = (string) $response->getBody();

        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString('Before', $page);
        $this->assertStringNotContainsString('secret', $page);
    }

    #[Test]
    public function the_author_gets_the_source_to_edit(): void
    {
        $post = $this->startDiscussion(2, 'Before [LOGIN]secret[/LOGIN] after')['post'];

        $this->assertSame('Before [LOGIN]secret[/LOGIN] after', $this->post($post, 2)['content']);
        $this->assertArrayNotHasKey('content', $this->post($post, 3));
        $this->assertArrayNotHasKey('content', $this->post($post));
    }
}
