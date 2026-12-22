# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [2.0.0] - 2026-12-22

### Changed

- **Breaking:** Requires Flarum 2.1.
- **Breaking:** Renamed the locale keys of the messages shown in place of hidden content.
- A migration converts the tags that version 0.1 stored as plain text.
- Any reply in the discussion now shows `[REPLY]` content in the first post.
- The Like and Reply composer buttons only show when Likes and Mentions are enabled.

### Fixed

- Liking or replying to a post did not show its `[LIKE]` or `[REPLY]` content. It now shows without a reload.
- Tags in lowercase, such as `[login]`, or with attributes were not hidden.
- Hidden content was sent in the plain text part of notification emails.

[2.0.0]: https://github.com/datlechin/flarum-bbcode-hide-content/compare/v2.0.0-beta.2...v2.0.0
