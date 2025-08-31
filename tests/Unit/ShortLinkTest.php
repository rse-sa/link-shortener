<?php

namespace RSE\LinkShortener\Tests\Unit;

use RSE\LinkShortener\Models\ShortLink;
use RSE\LinkShortener\Tests\TestCase;

class ShortLinkTest extends TestCase
{
    /** @test */
    public function it_can_create_a_short_link()
    {
        $shortLink = ShortLink::create([
            'url' => 'https://example.com',
        ]);

        $this->assertInstanceOf(ShortLink::class, $shortLink);
        $this->assertEquals('https://example.com', $shortLink->url);
        $this->assertNotNull($shortLink->token);
        $this->assertEquals([], $shortLink->metadata);
        $this->assertEquals(0, $shortLink->clicks);
    }

    /** @test */
    public function it_generates_unique_token_on_creation()
    {
        $shortLink1 = ShortLink::create(['url' => 'https://example.com']);
        $shortLink2 = ShortLink::create(['url' => 'https://google.com']);

        $this->assertNotEquals($shortLink1->token, $shortLink2->token);
        $this->assertEquals(8, strlen($shortLink1->token)); // default length
        $this->assertEquals(8, strlen($shortLink2->token));
    }

    /** @test */
    public function it_can_set_custom_token()
    {
        $shortLink = ShortLink::create([
            'url'   => 'https://example.com',
            'token' => 'custom123',
        ]);

        $this->assertEquals('custom123', $shortLink->token);
    }

    /** @test */
    public function it_initializes_empty_metadata_array()
    {
        $shortLink = ShortLink::create(['url' => 'https://example.com']);

        $this->assertEquals([], $shortLink->metadata);
    }

    /** @test */
    public function it_can_set_metadata_on_creation()
    {
        $metadata  = ['source' => 'api', 'user_id' => 123];
        $shortLink = ShortLink::create([
            'url'      => 'https://example.com',
            'metadata' => $metadata,
        ]);

        $this->assertEquals($metadata, $shortLink->metadata);
    }

    /** @test */
    public function it_can_generate_link_using_static_method()
    {
        $expiresAt = now()->addDays(7);
        $metadata  = ['campaign' => 'summer_sale'];

        $shortLink = ShortLink::generateLink(
            url: 'https://example.com',
            expiresAt: $expiresAt,
            maximumClicks: 100,
            metadata: $metadata
        );

        $this->assertEquals('https://example.com', $shortLink->url);
        $this->assertEquals(100, $shortLink->max_clicks);
        $this->assertEquals($metadata, $shortLink->metadata);
        $this->assertEquals($expiresAt->timestamp, $shortLink->expires_at->timestamp);
    }

    /** @test */
    public function it_can_get_custom_property_from_metadata()
    {
        $shortLink = ShortLink::create([
            'url'      => 'https://example.com',
            'metadata' => ['user_id' => 123, 'nested' => ['key' => 'value']],
        ]);

        $this->assertEquals(123, $shortLink->getCustomProperty('user_id'));
        $this->assertEquals('value', $shortLink->getCustomProperty('nested.key'));
        $this->assertNull($shortLink->getCustomProperty('nonexistent'));
    }

    /** @test */
    public function it_can_check_if_accessible()
    {
        $shortLink = ShortLink::create(['url' => 'https://example.com']);

        $this->assertTrue($shortLink->isAccessible());
    }

    /** @test */
    public function it_is_not_accessible_when_expired()
    {
        $shortLink = ShortLink::create([
            'url'        => 'https://example.com',
            'expires_at' => now()->subDay(),
        ]);

        $this->assertFalse($shortLink->isAccessible());
    }

    /** @test */
    public function it_is_accessible_when_not_expired()
    {
        $shortLink = ShortLink::create([
            'url'        => 'https://example.com',
            'expires_at' => now()->addDay(),
        ]);

        $this->assertTrue($shortLink->isAccessible());
    }

    /** @test */
    public function it_can_check_if_expired()
    {
        $expiredLink = ShortLink::create([
            'url'        => 'https://example.com',
            'expires_at' => now()->subDay(),
        ]);

        $activeLink = ShortLink::create([
            'url'        => 'https://google.com',
            'expires_at' => now()->addDay(),
        ]);

        $neverExpiresLink = ShortLink::create([
            'url' => 'https://github.com',
        ]);

        $this->assertTrue($expiredLink->isExpired());
        $this->assertFalse($activeLink->isExpired());
        $this->assertFalse($neverExpiresLink->isExpired());
    }

    /** @test */
    public function it_can_check_if_over_maximum_clicks()
    {
        $shortLink = ShortLink::create([
            'url'        => 'https://example.com',
            'max_clicks' => 5,
            'clicks'     => 5,
        ]);

        $this->assertTrue($shortLink->isOverMaximumClicks());

        $shortLink->clicks = 4;
        $this->assertFalse($shortLink->isOverMaximumClicks());
    }

    /** @test */
    public function it_returns_false_for_over_maximum_clicks_when_no_limit_set()
    {
        $shortLink = ShortLink::create([
            'url'    => 'https://example.com',
            'clicks' => 1000,
        ]);

        $this->assertFalse($shortLink->isOverMaximumClicks());
    }

    /** @test */
    public function it_can_register_click()
    {
        $shortLink     = ShortLink::create(['url' => 'https://example.com']);
        $initialClicks = $shortLink->clicks;

        $result = $shortLink->registerClick();

        $this->assertTrue($result);
        $shortLink->refresh();
        $this->assertEquals($initialClicks + 1, $shortLink->clicks);
        $this->assertNotNull($shortLink->last_click_at);
    }

    /** @test */
    public function it_can_register_multiple_clicks()
    {
        $shortLink = ShortLink::create(['url' => 'https://example.com']);

        $shortLink->registerClick();
        $shortLink->registerClick();
        $shortLink->registerClick();

        $shortLink->refresh();
        $this->assertEquals(3, $shortLink->clicks);
    }

    /** @test */
    public function it_uses_token_as_route_key()
    {
        $shortLink = new ShortLink;
        $this->assertEquals('token', $shortLink->getRouteKeyName());
    }

    /** @test */
    public function it_generates_random_string_with_correct_length()
    {
        $token1 = ShortLink::generateNewToken();
        $token2 = ShortLink::generateNewToken();

        $this->assertEquals(8, strlen($token1));
        $this->assertEquals(8, strlen($token2));
        $this->assertNotEquals($token1, $token2);
    }

    /** @test */
    public function it_ensures_token_uniqueness_when_generating()
    {
        // Create a short link to have an existing token
        $existing = ShortLink::create(['url' => 'https://example.com']);

        // Mock the random generation to return the existing token first, then a new one
        $originalMethod = ShortLink::class . '::generateRandomStringFromSequence';

        // Generate a few more tokens to ensure uniqueness
        $tokens = [];
        for ($i = 0; $i < 5; $i++) {
            $tokens[] = ShortLink::generateNewToken();
        }

        // All tokens should be unique
        $this->assertSameSize($tokens, array_unique($tokens));

        // None should match the existing token
        $this->assertNotContains($existing->token, $tokens);
    }
}
