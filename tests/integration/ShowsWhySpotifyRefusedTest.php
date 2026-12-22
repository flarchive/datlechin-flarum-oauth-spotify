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
use Flarum\User\RegistrationToken;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class ShowsWhySpotifyRefusedTest extends TestCase
{
    use LogsInWithSpotify;
    use RetrievesAuthorizedUsers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('fof-oauth', 'datlechin-oauth-spotify');
        $this->enableSpotify();
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function refusals(): array
    {
        return [
            'web api error object' => [
                'application/json',
                '{"error":{"status":403,"message":"Insufficient client scope"}}',
                'Insufficient client scope',
            ],
            'plain text' => [
                'text/plain',
                'User not registered in the Developer Dashboard',
                'User not registered in the Developer Dashboard',
            ],
            'empty body' => ['text/plain', '', 'Forbidden'],
        ];
    }

    #[Test]
    #[DataProvider('refusals')]
    public function a_refused_profile_request_shows_spotifys_message(string $type, string $body, string $message): void
    {
        $this->fakeSpotify(new Response(403, ['Content-Type' => $type], $body));

        $response = $this->spotifyCallback();

        $this->assertSame(401, $response->getStatusCode());
        $this->assertStringContainsString($message, (string) $response->getBody());
        $this->assertSame(0, RegistrationToken::query()->count());
    }
}
