<?php

namespace RSE\LinkShortener\Tests\Unit;

use RSE\LinkShortener\LinkShortener;
use RSE\LinkShortener\Tests\TestCase;

class LinkShortenerServiceProviderTest extends TestCase
{
    /** @test */
    public function it_registers_link_shortener_service()
    {
        $linkShortener = app('link-shortener');

        $this->assertInstanceOf(LinkShortener::class, $linkShortener);
    }

    /** @test */
    public function it_provides_scoped_instance()
    {
        $instance1 = app('link-shortener');
        $instance2 = app('link-shortener');

        // Should be the same instance within the same request
        $this->assertSame($instance1, $instance2);
    }

    /** @test */
    public function it_merges_configuration()
    {
        $this->assertNotNull(config('link-shortener.table'));
        $this->assertNotNull(config('link-shortener.token_length'));
        $this->assertNotNull(config('link-shortener.token_sequence'));
    }
}
