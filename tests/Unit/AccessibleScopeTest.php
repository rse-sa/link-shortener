<?php

namespace RSE\LinkShortener\Tests\Unit;

use RSE\LinkShortener\Models\ShortLink;
use RSE\LinkShortener\Tests\TestCase;

class AccessibleScopeTest extends TestCase
{
    /** @test */
    public function accessible_scope_excludes_expired_links()
    {
        // Create an expired link
        $expiredLink = ShortLink::create([
            'url'        => 'https://expired.com',
            'expires_at' => now()->subDay(),
        ]);

        // Create a valid link
        $validLink = ShortLink::create([
            'url'        => 'https://valid.com',
            'expires_at' => now()->addDay(),
        ]);

        $accessibleLinks = ShortLink::all();

        $this->assertCount(1, $accessibleLinks);
        $this->assertEquals($validLink->id, $accessibleLinks->first()->id);
    }

    /** @test */
    public function accessible_scope_excludes_over_limit_clicks()
    {
        // Create a link that's over the click limit
        $overLimitLink = ShortLink::create([
            'url'        => 'https://overlimit.com',
            'max_clicks' => 5,
            'clicks'     => 5,
        ]);

        // Create a valid link
        $validLink = ShortLink::create([
            'url'        => 'https://valid.com',
            'max_clicks' => 5,
            'clicks'     => 3,
        ]);

        $accessibleLinks = ShortLink::all();

        $this->assertCount(1, $accessibleLinks);
        $this->assertEquals($validLink->id, $accessibleLinks->first()->id);
    }

    /** @test */
    public function accessible_scope_includes_links_without_expiry()
    {
        $linkWithoutExpiry = ShortLink::create([
            'url' => 'https://never-expires.com',
        ]);

        $accessibleLinks = ShortLink::all();

        $this->assertCount(1, $accessibleLinks);
        $this->assertEquals($linkWithoutExpiry->id, $accessibleLinks->first()->id);
    }

    /** @test */
    public function accessible_scope_includes_links_without_click_limit()
    {
        $linkWithoutLimit = ShortLink::create([
            'url'    => 'https://no-limit.com',
            'clicks' => 1000,
        ]);

        $accessibleLinks = ShortLink::all();

        $this->assertCount(1, $accessibleLinks);
        $this->assertEquals($linkWithoutLimit->id, $accessibleLinks->first()->id);
    }

    /** @test */
    public function can_bypass_accessible_scope_with_without_global_scopes()
    {
        // Create an expired link
        ShortLink::create([
            'url'        => 'https://expired.com',
            'expires_at' => now()->subDay(),
        ]);

        // Create an over-limit link
        ShortLink::create([
            'url'        => 'https://overlimit.com',
            'max_clicks' => 1,
            'clicks'     => 2,
        ]);

        $allLinks        = ShortLink::withoutGlobalScopes()->get();
        $accessibleLinks = ShortLink::all();

        $this->assertCount(2, $allLinks);
        $this->assertCount(0, $accessibleLinks);
    }
}
