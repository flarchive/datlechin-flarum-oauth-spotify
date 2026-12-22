<?php

/*
 * This file is part of datlechin/flarum-oauth-spotify.
 *
 * Copyright (c) 2023 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Datlechin\OAuthSpotify\Tests\unit;

use Datlechin\OAuthSpotify\Providers\SpotifyResourceOwner;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class ReadsTheSpotifyProfileTest extends TestCase
{
    #[Test]
    public function the_largest_image_is_used(): void
    {
        $owner = new SpotifyResourceOwner(['images' => [
            ['url' => 'https://i.scdn.co/image/small', 'width' => 64, 'height' => 64],
            ['url' => 'https://i.scdn.co/image/large', 'width' => 300, 'height' => 300],
            ['url' => 'https://i.scdn.co/image/medium', 'width' => 120, 'height' => 120],
        ]]);

        $this->assertSame('https://i.scdn.co/image/large', $owner->getImageUrl());
    }

    #[Test]
    public function an_image_without_a_width_is_still_used(): void
    {
        $owner = new SpotifyResourceOwner(['images' => [
            ['url' => 'https://i.scdn.co/image/only', 'width' => null, 'height' => null],
        ]]);

        $this->assertSame('https://i.scdn.co/image/only', $owner->getImageUrl());
    }

    #[Test]
    public function missing_fields_read_as_null(): void
    {
        $owner = new SpotifyResourceOwner(['id' => 'sp-1', 'display_name' => null, 'images' => []]);

        $this->assertSame('sp-1', $owner->getId());
        $this->assertNull($owner->getDisplayName());
        $this->assertNull($owner->getEmail());
        $this->assertNull($owner->getImageUrl());
    }
}
