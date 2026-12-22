<?php

/*
 * This file is part of datlechin/flarum-oauth-spotify.
 *
 * Copyright (c) 2023 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Datlechin\OAuthSpotify\Providers;

use League\OAuth2\Client\Provider\AbstractProvider;
use League\OAuth2\Client\Provider\Exception\IdentityProviderException;
use League\OAuth2\Client\Token\AccessToken;
use League\OAuth2\Client\Tool\BearerAuthorizationTrait;
use Psr\Http\Message\ResponseInterface;

class SpotifyProvider extends AbstractProvider
{
    use BearerAuthorizationTrait;

    public function getBaseAuthorizationUrl(): string
    {
        return 'https://accounts.spotify.com/authorize';
    }

    /**
     * @param  array<string, mixed>  $params
     */
    public function getBaseAccessTokenUrl(array $params): string
    {
        return 'https://accounts.spotify.com/api/token';
    }

    public function getResourceOwnerDetailsUrl(AccessToken $token): string
    {
        return 'https://api.spotify.com/v1/me';
    }

    /**
     * @return string[]
     */
    protected function getDefaultScopes(): array
    {
        return ['user-read-email'];
    }

    /**
     * @param  array<string, mixed>|string  $data
     */
    protected function checkResponse(ResponseInterface $response, $data): void
    {
        if ($response->getStatusCode() < 400) {
            return;
        }

        throw new IdentityProviderException(
            $this->errorMessage($data) ?? $response->getReasonPhrase(),
            $response->getStatusCode(),
            $data
        );
    }

    /**
     * The accounts service sends `{"error": "...", "error_description": "..."}`, the Web API
     * `{"error": {"status": 403, "message": "..."}}`, and some errors are plain text.
     *
     * @param  array<string, mixed>|string  $data
     */
    private function errorMessage(array|string $data): ?string
    {
        if (is_string($data)) {
            return trim($data) ?: null;
        }

        $error = $data['error'] ?? null;

        foreach ([$data['error_description'] ?? null, is_array($error) ? $error['message'] ?? null : $error] as $message) {
            if (is_string($message) && $message !== '') {
                return $message;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $response
     */
    protected function createResourceOwner(array $response, AccessToken $token): SpotifyResourceOwner
    {
        return new SpotifyResourceOwner($response);
    }
}
