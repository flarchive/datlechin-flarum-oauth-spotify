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

use Datlechin\OAuthSpotify\Providers\Spotify;
use Dflydev\FigCookies\SetCookies;
use Flarum\Settings\SettingsRepositoryInterface;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use League\OAuth2\Client\Provider\AbstractProvider;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * Runs the OAuth round trip through the real routes and the real Spotify client,
 * with Spotify's HTTP responses faked.
 */
trait LogsInWithSpotify
{
    /**
     * @var array<int, array{request: RequestInterface}>
     */
    protected array $spotifyRequests = [];

    protected function enableSpotify(): void
    {
        $this->setting('fof-oauth.spotify', 1);
        $this->setting('fof-oauth.spotify.client_id', 'spotify-client');
        $this->setting('fof-oauth.spotify.client_secret', 'spotify-secret');
    }

    /**
     * Fake Spotify's token endpoint, and answer `GET /v1/me` with the given profile or response.
     *
     * @param  array<string, mixed>|ResponseInterface  $me
     */
    protected function fakeSpotify(array|ResponseInterface $me): void
    {
        $container = $this->app()->getContainer();

        $handler = HandlerStack::create(new MockHandler([
            new Response(200, ['Content-Type' => 'application/json'], (string) json_encode([
                'access_token' => 'spotify-token',
                'token_type' => 'Bearer',
                'expires_in' => 3600,
            ])),
            $me instanceof ResponseInterface
                ? $me
                : new Response(200, ['Content-Type' => 'application/json'], (string) json_encode($me)),
        ]));
        $handler->push(Middleware::history($this->spotifyRequests));

        $http = new Client(['handler' => $handler]);

        $container->instance(Spotify::class, new class($container->make(SettingsRepositoryInterface::class), $http) extends Spotify {
            public function __construct(SettingsRepositoryInterface $settings, private Client $http)
            {
                parent::__construct($settings);
            }

            public function provider(string $redirectUri): AbstractProvider
            {
                return parent::provider($redirectUri)->setHttpClient($this->http);
            }
        });
    }

    /**
     * Start the login as a guest, follow Spotify's redirect back, and return the callback response.
     */
    protected function spotifyCallback(string $returnTo = '/'): ResponseInterface
    {
        $start = $this->send($this->request('GET', '/auth/spotify')->withQueryParams(['returnTo' => $returnTo]));

        $this->assertSame(302, $start->getStatusCode(), (string) $start->getBody());

        return $this->send(
            $this->request('GET', '/auth/spotify')
                ->withQueryParams(['code' => 'spotify-code', 'state' => $this->stateFrom($start)])
                ->withCookieParams($this->cookiesFrom($start))
        );
    }

    /**
     * The same round trip, started by a logged in user who links Spotify from their settings.
     */
    protected function spotifyLinkCallback(int $userId): ResponseInterface
    {
        $start = $this->requestAsUser(
            $this->request('GET', '/auth/spotify')->withQueryParams(['linkTo' => $userId, 'returnTo' => '/settings']),
            $userId
        );

        $response = $this->send($start);

        $this->assertSame(302, $response->getStatusCode(), (string) $response->getBody());

        // Keep the remember cookie of the first request: a new one would drop the session holding the state.
        return $this->send(
            $this->request('GET', '/auth/spotify')
                ->withQueryParams(['code' => 'spotify-code', 'state' => $this->stateFrom($response)])
                ->withCookieParams(array_merge($start->getCookieParams(), $this->cookiesFrom($response)))
                ->withAttribute('bypassCsrfToken', true)
        );
    }

    protected function stateFrom(ResponseInterface $redirect): string
    {
        parse_str((string) parse_url($redirect->getHeaderLine('Location'), PHP_URL_QUERY), $query);

        return (string) $query['state'];
    }

    /**
     * @return array<string, string>
     */
    protected function cookiesFrom(ResponseInterface $response): array
    {
        $cookies = [];

        foreach (SetCookies::fromResponse($response)->getAll() as $cookie) {
            $cookies[$cookie->getName()] = (string) $cookie->getValue();
        }

        return $cookies;
    }
}
