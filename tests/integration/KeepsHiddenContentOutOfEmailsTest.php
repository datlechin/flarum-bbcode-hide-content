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
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Mail\Events\MessageSending;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Mime\Email;

class KeepsHiddenContentOutOfEmailsTest extends TestCase
{
    use RetrievesAuthorizedUsers;
    use WritesPosts;

    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('flarum-likes', 'flarum-subscriptions', 'datlechin-bbcode-hide-content');

        $this->prepareDatabase([
            User::class => [
                $this->normalUser(),
                ['id' => 3, 'username' => 'reader', 'email' => 'reader@machine.local', 'is_email_confirmed' => 1],
            ],
        ]);
    }

    #[Test]
    public function a_follower_is_emailed_the_reply_without_it(): void
    {
        $email = $this->emailForReply('Visible [LIKE]secret[/LIKE]');

        $this->assertStringContainsString('Visible', $email->getHtmlBody());
        $this->assertStringContainsString('You must like this post to see this content.', $email->getHtmlBody());
        $this->assertStringNotContainsString('secret', $email->getHtmlBody());

        $this->assertStringContainsString('Visible', $email->getTextBody());
        $this->assertStringContainsString('You must like this post to see this content.', $email->getTextBody());
        $this->assertStringNotContainsString('secret', $email->getTextBody());
    }

    #[Test]
    public function a_follower_who_may_see_it_is_emailed_it(): void
    {
        $this->grant('post.bypassLikeRequirement');

        $email = $this->emailForReply('Visible [LIKE]secret[/LIKE]');

        $this->assertStringContainsString('secret', $email->getHtmlBody());
        $this->assertStringContainsString('secret', $email->getTextBody());
    }

    private function emailForReply(string $content): Email
    {
        $discussion = $this->startDiscussion(3, 'Something to follow')['discussion'];

        $this->database()->table('discussion_user')->updateOrInsert(
            ['discussion_id' => $discussion, 'user_id' => 3],
            ['last_read_post_number' => 1, 'subscription' => 'follow']
        );

        $emails = [];

        $this->app()->getContainer()->make(Dispatcher::class)->listen(MessageSending::class, function (MessageSending $event) use (&$emails) {
            $emails[] = $event->message;
        });

        $this->reply(2, $discussion, $content);

        $this->assertCount(1, $emails);
        $this->assertInstanceOf(Email::class, $emails[0]);

        return $emails[0];
    }
}
