# Log in with Spotify

[![License](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE.md) [![Latest Stable Version](https://img.shields.io/packagist/v/datlechin/flarum-oauth-spotify.svg)](https://packagist.org/packages/datlechin/flarum-oauth-spotify) [![Total Downloads](https://img.shields.io/packagist/dt/datlechin/flarum-oauth-spotify.svg)](https://packagist.org/packages/datlechin/flarum-oauth-spotify)

A [Flarum](https://flarum.org) extension. Adds Spotify as a log in provider to [FoF OAuth](https://github.com/FriendsOfFlarum/oauth).

## Features

- A "Log In with Spotify" button in the log in and sign up modals.
- New members get their Spotify display name and profile picture filled in when they sign up.
- Members can link Spotify to an existing account from their security settings.

## Installation

Requires Flarum 2.0 and FoF OAuth 2.0.

```sh
composer require datlechin/flarum-oauth-spotify:"*"
```

## Updating

```sh
composer update datlechin/flarum-oauth-spotify:"*"
php flarum cache:clear
```

## Settings

1. Create an app in the [Spotify Developer Dashboard](https://developer.spotify.com/dashboard) and add `https://your-forum.example/auth/spotify` as a redirect URI.
2. In the admin, open **FoF OAuth**, enable Spotify and enter the client ID and client secret.

On Spotify's Personal tier, only the app owner and the users added under **User Management** can log in.

Spotify does not verify email addresses, and does not send them to Personal tier apps, so new members confirm theirs by email. If a forum account already uses the address, the member is asked to log in and link Spotify instead.

## Links

- [Packagist](https://packagist.org/packages/datlechin/flarum-oauth-spotify)
- [GitHub](https://github.com/datlechin/flarum-oauth-spotify)
- [Discuss](https://discuss.flarum.org/d/33338)
