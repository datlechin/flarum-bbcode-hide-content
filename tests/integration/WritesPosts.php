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

use Psr\Http\Message\ResponseInterface;

trait WritesPosts
{
    /**
     * @return array{discussion: int, post: int}
     */
    protected function startDiscussion(int $userId, string $content): array
    {
        $response = $this->send(
            $this->request('POST', '/api/discussions', [
                'authenticatedAs' => $userId,
                'json' => ['data' => ['type' => 'discussions', 'attributes' => ['title' => 'A discussion', 'content' => $content]]],
            ])->withAttribute('bypassThrottling', true)
        );

        $this->assertSame(201, $response->getStatusCode(), (string) $response->getBody());

        $body = $this->json($response);

        return [
            'discussion' => (int) $body['data']['id'],
            'post' => (int) $body['data']['relationships']['firstPost']['data']['id'],
        ];
    }

    protected function reply(int $userId, int $discussionId, string $content): ResponseInterface
    {
        $response = $this->send(
            $this->request('POST', '/api/posts', [
                'authenticatedAs' => $userId,
                'json' => ['data' => [
                    'type' => 'posts',
                    'attributes' => ['content' => $content],
                    'relationships' => ['discussion' => ['data' => ['type' => 'discussions', 'id' => (string) $discussionId]]],
                ]],
            ])->withAttribute('bypassThrottling', true)
        );

        $this->assertSame(201, $response->getStatusCode(), (string) $response->getBody());

        return $response;
    }

    /**
     * @return array<string, mixed>
     */
    protected function post(int $postId, ?int $userId = null): array
    {
        $response = $this->send($this->request('GET', "/api/posts/$postId", $userId ? ['authenticatedAs' => $userId] : []));

        $this->assertSame(200, $response->getStatusCode(), (string) $response->getBody());

        return $this->json($response)['data']['attributes'];
    }

    protected function contentHtml(int $postId, ?int $userId = null): string
    {
        return $this->post($postId, $userId)['contentHtml'];
    }

    /**
     * Before the first request: permissions are cached once the app is up.
     */
    protected function grant(string $permission, int $groupId = 3): void
    {
        $this->prepareDatabase(['group_permission' => [['group_id' => $groupId, 'permission' => $permission]]]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function json(ResponseInterface $response): array
    {
        return json_decode((string) $response->getBody(), true);
    }
}
