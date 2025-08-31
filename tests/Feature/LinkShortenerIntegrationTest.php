<?php

namespace RSE\LinkShortener\Tests\Feature;

use RSE\LinkShortener\LinkShortener;
use RSE\LinkShortener\Models\ShortLink;
use RSE\LinkShortener\Tests\TestCase;

class LinkShortenerIntegrationTest extends TestCase
{
    /** @test */
    public function complete_workflow_creates_and_locates_link()
    {
        // Create a short link
        $shortener = new LinkShortener('https://laravel.com');
        $shortLink = $shortener
            ->setMaxClicks(10)
            ->setExpiresAt(now()->addMonth())
            ->setCustomProperty('created_by', 'test')
            ->save();

        // Verify it was created
        $this->assertDatabaseHas('short_links', [
            'url'        => 'https://laravel.com',
            'max_clicks' => 10,
        ]);

        // Locate the link
        $found = (new LinkShortener)->locate($shortLink->token);
        $this->assertNotNull($found);
        $this->assertEquals('https://laravel.com', $found->url);
        $this->assertEquals('test', $found->getCustomProperty('created_by'));

        // Register clicks
        $found->registerClick();
        $found->registerClick();

        $found->refresh();
        $this->assertEquals(2, $found->clicks);
        $this->assertTrue($found->isAccessible());
    }

    /** @test */
    public function expired_link_workflow()
    {
        // Create an expired link
        $shortLink = ShortLink::create([
            'url'        => 'https://expired.com',
            'expires_at' => now()->subDay(),
        ]);

        // Should not be found by locate (due to accessible scope)
        $shortener = new LinkShortener;
        $found     = $shortener->locate($shortLink->token);
        $this->assertNull($found);

        // But should exist when bypassing scope
        $directFound = ShortLink::withoutGlobalScopes()->where('token', $shortLink->token)->first();
        $this->assertNotNull($directFound);
        $this->assertTrue($directFound->isExpired());
        $this->assertFalse($directFound->isAccessible());
    }

    /** @test */
    public function over_limit_clicks_workflow()
    {
        // Create a link with click limit
        $shortLink = ShortLink::create([
            'url'        => 'https://limited.com',
            'max_clicks' => 2,
        ]);

        // Use up the clicks
        $shortLink->registerClick();

        // Should still be accessible (clicks equals max_clicks, not over)
        $this->assertTrue($shortLink->fresh()->isAccessible());

        // One more click should make it inaccessible
        $shortLink->registerClick();
        $this->assertFalse($shortLink->fresh()->isAccessible());

        // Should not be found by locate anymore
        $shortener = new LinkShortener;
        $found     = $shortener->locate($shortLink->token);
        $this->assertNull($found);
    }
}
