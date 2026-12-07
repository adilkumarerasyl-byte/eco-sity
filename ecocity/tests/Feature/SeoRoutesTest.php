<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_sitemap_robots_and_about_return_ok(): void
    {
        $sitemap = $this->get('/sitemap.xml');
        $sitemap->assertOk();
        $sitemap->assertSee('<urlset', false);
        $sitemap->assertSee('/events', false);

        $robots = $this->get('/robots.txt');
        $robots->assertOk();
        $robots->assertSee('User-agent', false);

        $about = $this->get('/about');
        $about->assertOk();
    }
}
