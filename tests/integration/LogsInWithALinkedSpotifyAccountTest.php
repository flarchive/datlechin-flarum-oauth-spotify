<?php

/*
 * This file is part of datlechin/flarum-oauth-spotify.
 *
 * Copyright (c) 2023 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Datlechin\OAuthSpotify\Tests\integration;

use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\TestCase;
use Flarum\User\LoginProvider;
use Flarum\User\User;
use PHPUnit\Framework\Attributes\Test;

class LogsInWithALinkedSpotifyAccountTest extends TestCase
{
    use LogsInWithSpotify;
    use RetrievesAuthorizedUsers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('fof-oauth', 'datlechin-oauth-spotify');
        $this->enableSpotify();
        $this->setting('fof-oauth.update_email_from_provider', 0);

        // A link made by the 1.x release, which stored the same identifier.
        $this->prepareDatabase([
            User::class => [
                $this->normalUser(),
            ],
            LoginProvider::class => [
                ['id' => 1, 'user_id' => 2, 'provider' => 'spotify', 'identifier' => 'sp-1', 'created_at' => '2023-06-01 00:00:00'],
            ],
        ]);
    }

    #[Test]
    public function a_linked_account_logs_in(): void
    {
        $this->fakeSpotify(['id' => 'sp-1', 'display_name' => 'listener']);

        $response = $this->spotifyCallback('/d/1');

        $this->assertSame(302, $response->getStatusCode(), (string) $response->getBody());
        $this->assertSame('/d/1', $response->getHeaderLine('Location'));
        $this->assertArrayHasKey('flarum_remember', $this->cookiesFrom($response));

        $forum = $this->send(
            $this->request('GET', '/api')->withCookieParams($this->cookiesFrom($response))
        );

        $this->assertSame('2', json_decode((string) $forum->getBody(), true)['data']['relationships']['actor']['data']['id'] ?? null);
    }

    #[Test]
    public function a_member_links_spotify_from_their_settings(): void
    {
        $this->prepareDatabase([
            User::class => [
                ['id' => 3, 'username' => 'second', 'email' => 'second@machine.local', 'is_email_confirmed' => 1],
            ],
        ]);
        $this->fakeSpotify(['id' => 'sp-2', 'display_name' => 'second']);

        $response = $this->spotifyLinkCallback(3);

        $this->assertSame(302, $response->getStatusCode(), (string) $response->getBody());
        $this->assertSame('/settings?_flarum_linked=spotify', $response->getHeaderLine('Location'));
        $this->assertSame(3, LoginProvider::where('provider', 'spotify')->where('identifier', 'sp-2')->value('user_id'));
    }

    #[Test]
    public function a_spotify_account_linked_to_someone_else_cannot_be_linked_again(): void
    {
        $this->prepareDatabase([
            User::class => [
                ['id' => 3, 'username' => 'second', 'email' => 'second@machine.local', 'is_email_confirmed' => 1],
            ],
        ]);
        $this->fakeSpotify(['id' => 'sp-1', 'display_name' => 'listener']);

        $response = $this->spotifyLinkCallback(3);

        $this->assertSame(401, $response->getStatusCode());
        $this->assertSame(2, LoginProvider::where('provider', 'spotify')->where('identifier', 'sp-1')->value('user_id'));
    }
}
