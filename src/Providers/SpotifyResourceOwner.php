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

use League\OAuth2\Client\Provider\ResourceOwnerInterface;

class SpotifyResourceOwner implements ResourceOwnerInterface
{
    /**
     * @param  array<string, mixed>  $response
     */
    public function __construct(
        protected array $response
    ) {
    }

    public function getId(): string
    {
        return $this->string('id') ?? '';
    }

    public function getDisplayName(): ?string
    {
        return $this->string('display_name');
    }

    public function getEmail(): ?string
    {
        return $this->string('email');
    }

    /**
     * The URL of the largest profile image.
     */
    public function getImageUrl(): ?string
    {
        $images = $this->response['images'] ?? null;
        $url = null;
        $width = -1;

        foreach (is_array($images) ? $images : [] as $image) {
            if (! is_array($image) || ! is_string($image['url'] ?? null) || $image['url'] === '') {
                continue;
            }

            // Spotify usually lists a 64px image before a 300px one. The width can be null.
            $imageWidth = is_int($image['width'] ?? null) ? $image['width'] : 0;

            if ($imageWidth > $width) {
                $url = $image['url'];
                $width = $imageWidth;
            }
        }

        return $url;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->response;
    }

    private function string(string $key): ?string
    {
        $value = $this->response[$key] ?? null;

        return is_string($value) && $value !== '' ? $value : null;
    }
}
