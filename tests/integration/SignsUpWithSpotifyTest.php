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
use Flarum\User\RegistrationToken;
use Flarum\User\User;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;

class SignsUpWithSpotifyTest extends TestCase
{
    use LogsInWithSpotify;
    use RetrievesAuthorizedUsers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('fof-oauth', 'datlechin-oauth-spotify');
        $this->enableSpotify();
        $this->setting('fof-oauth.update_email_from_provider', 0);
    }

    #[Test]
    public function the_code_is_exchanged_and_the_profile_read_with_the_token(): void
    {
        $this->fakeSpotify(['id' => 'sp-1', 'display_name' => 'listener']);

        $this->spotifyCallback();

        [$token, $me] = array_column($this->spotifyRequests, 'request');

        $this->assertSame('POST', $token->getMethod());
        $this->assertSame('https://accounts.spotify.com/api/token', (string) $token->getUri());
        parse_str((string) $token->getBody(), $body);
        $this->assertSame('authorization_code', $body['grant_type']);
        $this->assertSame('spotify-code', $body['code']);
        $this->assertSame('spotify-client', $body['client_id']);
        $this->assertSame('spotify-secret', $body['client_secret']);

        $this->assertSame('GET', $me->getMethod());
        $this->assertSame('https://api.spotify.com/v1/me', (string) $me->getUri());
        $this->assertSame('Bearer spotify-token', $me->getHeaderLine('Authorization'));
    }

    #[Test]
    public function a_new_user_gets_a_sign_up_form_filled_in_from_their_profile(): void
    {
        $this->fakeSpotify([
            'id' => 'sp-1',
            'display_name' => 'listener',
            'email' => 'listener@example.com',
            'images' => [
                ['url' => 'https://i.scdn.co/image/small', 'width' => 64, 'height' => 64],
                ['url' => 'https://i.scdn.co/image/large', 'width' => 300, 'height' => 300],
            ],
        ]);

        $token = $this->registrationToken($this->spotifyCallback());

        $this->assertSame('spotify', $token->provider);
        $this->assertSame('sp-1', $token->identifier);
        $this->assertSame(['avatar_url' => 'https://i.scdn.co/image/large'], $token->user_attributes);
        $this->assertSame('listener', $token->payload['display_name']);

        $response = $this->send($this->request('POST', '/api/registration-token', ['json' => ['token' => $token->token]]));
        $suggested = json_decode((string) $response->getBody(), true);

        $this->assertSame(200, $response->getStatusCode(), (string) $response->getBody());
        $this->assertSame('listener', $suggested['username']);
        $this->assertSame('listener@example.com', $suggested['email']);
    }

    #[Test]
    public function the_email_from_spotify_is_suggested_and_must_be_confirmed(): void
    {
        $this->fakeSpotify(['id' => 'sp-1', 'display_name' => 'listener', 'email' => 'listener@example.com']);

        $callback = $this->spotifyCallback();
        $response = $this->signUp($callback, 'listener', 'listener@example.com');

        $this->assertSame(201, $response->getStatusCode(), (string) $response->getBody());

        $user = User::where('username', 'listener')->firstOrFail();

        $this->assertFalse((bool) $user->is_email_confirmed);
        $this->assertSame($user->id, LoginProvider::where('provider', 'spotify')->where('identifier', 'sp-1')->value('user_id'));
    }

    #[Test]
    public function a_profile_without_an_email_can_still_sign_up(): void
    {
        $this->fakeSpotify(['id' => 'sp-2', 'display_name' => null, 'images' => []]);

        $callback = $this->spotifyCallback();

        $this->assertSame([], $this->registrationToken($callback)->user_attributes);

        $response = $this->signUp($callback, 'typed', 'typed@example.com');

        $this->assertSame(201, $response->getStatusCode(), (string) $response->getBody());
        $this->assertSame(
            User::where('username', 'typed')->value('id'),
            LoginProvider::where('provider', 'spotify')->where('identifier', 'sp-2')->value('user_id')
        );
    }

    #[Test]
    public function an_email_from_spotify_never_logs_in_an_existing_account(): void
    {
        $this->prepareDatabase([
            User::class => [
                ['id' => 3, 'username' => 'owner', 'email' => 'owner@example.com', 'is_email_confirmed' => 1],
            ],
        ]);
        $this->fakeSpotify(['id' => 'sp-3', 'display_name' => 'attacker', 'email' => 'owner@example.com']);

        $response = $this->spotifyCallback();

        $this->assertSame(302, $response->getStatusCode(), (string) $response->getBody());
        $this->assertSame('/?_fof_oauth_unverified=spotify', $response->getHeaderLine('Location'));
        $this->assertArrayNotHasKey('flarum_remember', $this->cookiesFrom($response));
        $this->assertFalse(LoginProvider::where('provider', 'spotify')->exists());
    }

    private function registrationToken(ResponseInterface $response): RegistrationToken
    {
        $this->assertSame(302, $response->getStatusCode(), (string) $response->getBody());

        parse_str((string) parse_url($response->getHeaderLine('Location'), PHP_URL_QUERY), $query);

        return RegistrationToken::findOrFail($query['_flarum_auth'] ?? null);
    }

    /**
     * Submit the sign-up form the way the forum does after Spotify redirects back, in the same session.
     */
    private function signUp(ResponseInterface $callback, string $username, string $email): ResponseInterface
    {
        $token = $this->registrationToken($callback);

        $request = $this->request('POST', '/api/users', [
            'json' => [
                'data' => [
                    'type' => 'users',
                    'attributes' => [
                        'username' => $username,
                        'email' => $email,
                        'token' => $token->token,
                    ],
                ],
            ],
        ]);

        return $this->send(
            $request
                ->withCookieParams($this->cookiesFrom($callback))
                ->withHeader('X-CSRF-Token', $callback->getHeaderLine('X-CSRF-Token'))
        );
    }
}
