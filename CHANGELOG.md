# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [2.0.0] - 2026-12-22

### Changed

- **Breaking:** Requires Flarum 2.0, FoF OAuth 2.0.2 and PHP 8.2.
- Only the `user-read-email` scope is requested.
- The profile picture is the largest one Spotify has.

### Removed

- **Breaking:** The `SpotifyScope` class and the unused getters of `SpotifyResourceOwner`.

### Fixed

- Logging in failed with a type error when Spotify sent no email address or display name.
- Spotify's error message was shown as "Forbidden", or failed with a type error.
- The "Configure with FoF OAuth" button was missing from the extension page.

### Security

- **Breaking:** The email address from Spotify is no longer trusted, so it can no longer log in to an existing account with the same address. New members confirm it by email.

## [0.1.0] - 2023-09-09

Initial release.

[2.0.0]: https://github.com/datlechin/flarum-oauth-spotify/compare/v0.1.0...v2.0.0
[0.1.0]: https://github.com/datlechin/flarum-oauth-spotify/releases/tag/v0.1.0
