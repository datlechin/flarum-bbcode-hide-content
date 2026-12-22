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

use Carbon\Carbon;
use Flarum\Discussion\Discussion;
use Flarum\Post\Post;
use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\TestCase;
use Flarum\User\User;
use PHPUnit\Framework\Attributes\Test;

class ConvertsPlainTextTagsInOldPostsTest extends TestCase
{
    use RetrievesAuthorizedUsers;
    use WritesPosts;

    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('datlechin-bbcode-hide-content');

        // As 0.1 stored them: the tags were not known to the formatter, so they were kept as text.
        $this->prepareDatabase([
            User::class => [
                $this->normalUser(),
                ['id' => 3, 'username' => 'reader', 'email' => 'reader@machine.local', 'is_email_confirmed' => 1],
            ],
            Discussion::class => [
                ['id' => 1, 'title' => 'Old discussion', 'user_id' => 2, 'first_post_id' => 1, 'comment_count' => 3, 'last_post_number' => 4, 'created_at' => Carbon::now()],
            ],
            Post::class => [
                ['id' => 1, 'discussion_id' => 1, 'number' => 1, 'user_id' => 2, 'type' => 'comment', 'created_at' => Carbon::now(), 'content' => '<t><p>Before [LOGIN]secret[/LOGIN] after</p></t>'],
                ['id' => 2, 'discussion_id' => 1, 'number' => 2, 'user_id' => 2, 'type' => 'comment', 'created_at' => Carbon::now(), 'content' => '<t><p>[LIKE]first</p><p>second[/LIKE]</p></t>'],
                ['id' => 3, 'discussion_id' => 1, 'number' => 3, 'user_id' => 2, 'type' => 'comment', 'created_at' => Carbon::now(), 'content' => '<r><p><C><s>`</s>[LOGIN]x[/LOGIN]<e>`</e></C></p></r>'],
                ['id' => 4, 'discussion_id' => 1, 'number' => 4, 'user_id' => 2, 'type' => 'discussionRenamed', 'created_at' => Carbon::now(), 'content' => '["[LOGIN]a[/LOGIN]","b"]'],
            ],
        ]);
    }

    #[Test]
    public function old_posts_are_hidden_after_migrating(): void
    {
        $this->migrate();

        $this->assertStringNotContainsString('secret', $this->contentHtml(1));
        $this->assertStringContainsString('You must be logged in to see this content.', $this->contentHtml(1));
        $this->assertStringContainsString('secret', $this->contentHtml(1, 3));

        $this->assertStringNotContainsString('first', $this->contentHtml(2, 3));
        $this->assertStringNotContainsString('second', $this->contentHtml(2, 3));
        $this->assertStringContainsString('second', $this->contentHtml(2, 2));
    }

    #[Test]
    public function the_editor_gets_what_was_written(): void
    {
        $this->migrate();

        $this->assertSame('Before [LOGIN]secret[/LOGIN] after', $this->post(1, 1)['content']);
    }

    #[Test]
    public function code_and_event_posts_are_left_alone(): void
    {
        $this->migrate();

        $this->assertSame('<r><p><C><s>`</s>[LOGIN]x[/LOGIN]<e>`</e></C></p></r>', $this->storedContent(3));
        $this->assertSame('["[LOGIN]a[/LOGIN]","b"]', $this->storedContent(4));
    }

    #[Test]
    public function running_it_again_changes_nothing(): void
    {
        $this->migrate();
        $once = $this->storedContent(1);

        $this->migrate();

        $this->assertSame($once, $this->storedContent(1));
    }

    private function migrate(): void
    {
        $migration = require __DIR__.'/../../migrations/2026_12_22_000000_convert_legacy_hide_tags.php';

        $migration['up']($this->database()->getSchemaBuilder());
    }

    private function storedContent(int $postId): string
    {
        return $this->database()->table('posts')->where('id', $postId)->value('content');
    }
}
