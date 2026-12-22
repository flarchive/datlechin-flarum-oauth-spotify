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
use PHPUnit\Framework\Attributes\Test;

class SendsTheUserToSpotifyTest extends TestCase
{
    use LogsInWithSpotify;
    use RetrievesAuthorizedUsers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('fof-oauth', 'datlechin-oauth-spotify');
        $this->enableSpotify();
    }

    #[Test]
    public function the_log_in_button_is_listed_when_spotify_is_enabled(): void
    {
        $response = $this->send($this->request('GET', '/api'));

        $this->assertSame(200, $response->getStatusCode());

        $providers = json_decode((string) $response->getBody(), true)['data']['attributes']['fof-oauth'];

        $this->assertContains('spotify', array_column($providers, 'name'));
        $this->assertSame('fab fa-spotify', $providers[array_search('spotify', array_column($providers, 'name'))]['icon']);
    }

    #[Test]
    public function the_log_in_button_is_not_listed_when_spotify_is_disabled(): void
    {
        $this->setting('fof-oauth.spotify', 0);

        $response = $this->send($this->request('GET', '/api'));

        $providers = json_decode((string) $response->getBody(), true)['data']['attributes']['fof-oauth'];

        $this->assertNotContains('spotify', array_column($providers, 'name'));
    }

    #[Test]
    public function logging_in_redirects_to_spotify_with_the_app_and_email_scope(): void
    {
        $response = $this->send($this->request('GET', '/auth/spotify'));

        $this->assertSame(302, $response->getStatusCode());

        $location = $response->getHeaderLine('Location');
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

        $this->assertStringStartsWith('https://accounts.spotify.com/authorize?', $location);
        $this->assertSame('spotify-client', $query['client_id']);
        $this->assertSame('code', $query['response_type']);
        $this->assertSame('user-read-email', $query['scope']);
        $this->assertSame('http://localhost/auth/spotify', $query['redirect_uri']);
        $this->assertNotEmpty($query['state']);
    }

    #[Test]
    public function the_admin_sees_the_client_id_and_secret_fields(): void
    {
        $response = $this->send($this->request('GET', '/admin', ['authenticatedAs' => 1]));

        $this->assertSame(200, $response->getStatusCode());
        $body = (string) $response->getBody();

        $this->assertStringContainsString('"name":"spotify","icon":"fab fa-spotify"', $body);
        $this->assertStringContainsString('"fields":{"client_id":"required","client_secret":"required"}', $body);
    }
}
