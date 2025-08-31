<?php

namespace RSE\LinkShortener\Tests\Unit;

use RSE\LinkShortener\LinkShortener;
use RSE\LinkShortener\Models\ShortLink;
use RSE\LinkShortener\Tests\TestCase;

class LinkShortenerTest extends TestCase
{
    /** @test */
    public function it_can_be_instantiated_without_url()
    {
        $shortener = new LinkShortener;
        $this->assertInstanceOf(LinkShortener::class, $shortener);
    }

    /** @test */
    public function it_can_be_instantiated_with_url()
    {
        $shortener = new LinkShortener('https://example.com');
        $this->assertEquals('https://example.com', $shortener->url);
    }

    /** @test */
    public function it_can_set_url()
    {
        $shortener = new LinkShortener;
        $result    = $shortener->setUrl('https://example.com');

        $this->assertInstanceOf(LinkShortener::class, $result);
        $this->assertEquals('https://example.com', $shortener->url);
    }

    /** @test */
    public function it_can_set_max_clicks()
    {
        $shortener = new LinkShortener;
        $result    = $shortener->setMaxClicks(100);

        $this->assertInstanceOf(LinkShortener::class, $result);
        $this->assertEquals(100, $shortener->maxClicks);
    }

    /** @test */
    public function it_can_set_max_clicks_to_null()
    {
        $shortener = new LinkShortener;
        $shortener->setMaxClicks(100);
        $result = $shortener->setMaxClicks(null);

        $this->assertInstanceOf(LinkShortener::class, $result);
        $this->assertNull($shortener->maxClicks);
    }

    /** @test */
    public function it_can_set_expires_at()
    {
        $shortener = new LinkShortener;
        $expiresAt = now()->addDays(7);
        $result    = $shortener->setExpiresAt($expiresAt);

        $this->assertInstanceOf(LinkShortener::class, $result);
        $this->assertEquals($expiresAt, $shortener->expiresAt);
    }

    /** @test */
    public function it_can_set_expires_at_to_null()
    {
        $shortener = new LinkShortener;
        $shortener->setExpiresAt(now());
        $result = $shortener->setExpiresAt(null);

        $this->assertInstanceOf(LinkShortener::class, $result);
        $this->assertNull($shortener->expiresAt);
    }

    /** @test */
    public function it_can_set_custom_property()
    {
        $shortener = new LinkShortener;
        $result    = $shortener->setCustomProperty('user_id', 123);

        $this->assertInstanceOf(LinkShortener::class, $result);
        $this->assertEquals(['user_id' => 123], $shortener->metadata);
    }

    /** @test */
    public function it_can_set_multiple_custom_properties()
    {
        $shortener = new LinkShortener;
        $shortener->setCustomProperty('user_id', 123);
        $shortener->setCustomProperty('campaign', 'summer');

        $expected = ['user_id' => 123, 'campaign' => 'summer'];
        $this->assertEquals($expected, $shortener->metadata);
    }

    /** @test */
    public function it_can_set_custom_properties_array()
    {
        $shortener = new LinkShortener;
        $metadata  = ['user_id' => 123, 'campaign' => 'summer'];
        $result    = $shortener->setCustomProperties($metadata);

        $this->assertInstanceOf(LinkShortener::class, $result);
        $this->assertEquals($metadata, $shortener->metadata);
    }

    /** @test */
    public function set_custom_properties_add_to_existing_metadata()
    {
        $shortener = new LinkShortener;
        $shortener->setCustomProperty('old_key', 'old_value');
        $shortener->setCustomProperties(['new_key' => 'new_value']);

        $this->assertEquals([
            'old_key' => 'old_value',
            'new_key' => 'new_value',
        ], $shortener->metadata);
    }

    /** @test */
    public function it_can_save_and_create_short_link()
    {
        $shortener = new LinkShortener;
        $expiresAt = now()->addWeek();

        $shortLink = $shortener
            ->setUrl('https://example.com')
            ->setMaxClicks(50)
            ->setExpiresAt($expiresAt)
            ->setCustomProperty('source', 'api')
            ->save();

        $this->assertInstanceOf(ShortLink::class, $shortLink);
        $this->assertEquals('https://example.com', $shortLink->url);
        $this->assertEquals(50, $shortLink->max_clicks);
        $this->assertEquals($expiresAt->timestamp, $shortLink->expires_at->timestamp);
        $this->assertEquals(['source' => 'api'], $shortLink->metadata);
        $this->assertDatabaseHas('short_links', [
            'url'        => 'https://example.com',
            'max_clicks' => 50,
        ]);
    }

    /** @test */
    public function it_can_locate_short_link_by_token()
    {
        $shortLink = ShortLink::create([
            'url'   => 'https://example.com',
            'token' => 'test123',
        ]);

        $shortener = new LinkShortener;
        $found     = $shortener->locate('test123');

        $this->assertInstanceOf(ShortLink::class, $found);
        $this->assertEquals($shortLink->id, $found->id);
        $this->assertEquals('https://example.com', $found->url);
    }

    /** @test */
    public function locate_returns_null_for_nonexistent_token()
    {
        $shortener = new LinkShortener;
        $found     = $shortener->locate('nonexistent');

        $this->assertNull($found);
    }

    /** @test */
    public function locate_respects_accessible_scope()
    {
        $expiredLink = ShortLink::create([
            'url'        => 'https://expired.com',
            'token'      => 'expired123',
            'expires_at' => now()->subDay(),
        ]);

        $shortener = new LinkShortener;
        $found     = $shortener->locate('expired123');

        $this->assertNull($found);
    }

    /** @test */
    public function it_supports_method_chaining()
    {
        $shortener = new LinkShortener('https://example.com');

        $shortLink = $shortener
            ->setMaxClicks(100)
            ->setExpiresAt(now()->addMonth())
            ->setCustomProperty('user_id', 456)
            ->setCustomProperty('campaign', 'winter')
            ->save();

        $this->assertEquals('https://example.com', $shortLink->url);
        $this->assertEquals(100, $shortLink->max_clicks);
        $this->assertEquals(['user_id' => 456, 'campaign' => 'winter'], $shortLink->metadata);
    }
}
