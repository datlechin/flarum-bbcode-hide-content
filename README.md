# BBCode Hide Content

[![License](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE.md) [![Latest Stable Version](https://img.shields.io/packagist/v/datlechin/flarum-bbcode-hide-content.svg)](https://packagist.org/packages/datlechin/flarum-bbcode-hide-content) [![Total Downloads](https://img.shields.io/packagist/dt/datlechin/flarum-bbcode-hide-content.svg)](https://packagist.org/packages/datlechin/flarum-bbcode-hide-content) [![Sponsor](https://img.shields.io/github/sponsors/datlechin?logo=githubsponsors&label=Sponsor)](https://github.com/sponsors/datlechin)

A [Flarum](https://flarum.org) extension. Hide parts of a post from guests, or until the reader likes or replies to it.

![A post with hidden content](screenshots/forum.png)

## Features

- `[LOGIN]content[/LOGIN]` hides the content from guests.
- `[LIKE]content[/LIKE]` hides the content until the reader likes the post. Requires Likes.
- `[REPLY]content[/REPLY]` hides the content until the reader replies. In the first post, any reply in the discussion counts. In other posts, the reply must mention the post, such as with its Reply button. Requires Mentions.
- Composer buttons for the three tags.
- The author of the post always sees the content.
- Hidden content is left out of the API, the page that search engines and link embeds read, and notification emails.
- Forum search still matches hidden text.

## Installation

Requires Flarum 2.1 and PHP 8.2 or later.

```sh
composer require datlechin/flarum-bbcode-hide-content:"*"
```

## Updating

```sh
composer update datlechin/flarum-bbcode-hide-content:"*"
php flarum migrate
php flarum cache:clear
```

Version 0.1 stored the tags as plain text. The migration converts them in existing posts.

## Permissions

| Permission | Description |
| --- | --- |
| View content hidden until liked | Shows `[LIKE]` content without liking the post. |
| View content hidden until replied to | Shows `[REPLY]` content without replying to the post. |

Users who can edit a post see all of its content in the editor.

## Sponsors

If this extension is useful to you, you can sponsor the work via [GitHub Sponsors](https://github.com/sponsors/datlechin) or [Buy Me a Coffee](https://buymeacoffee.com/ngoquocdat).

## Links

- [Packagist](https://packagist.org/packages/datlechin/flarum-bbcode-hide-content)
- [GitHub](https://github.com/datlechin/flarum-bbcode-hide-content)
- [Discuss](https://discuss.flarum.org/d/31068)
