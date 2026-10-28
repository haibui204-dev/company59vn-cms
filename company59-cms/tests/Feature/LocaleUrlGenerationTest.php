<?php

namespace Tests\Feature;

use Tests\TestCase;

class LocaleUrlGenerationTest extends TestCase
{
    public function test_route_generation_does_not_leak_an_empty_locale_query(): void
    {
        $this->assertSame(url('/'), route('home'));
        $this->assertStringNotContainsString('locale=', route('projects.index'));
        $this->assertStringNotContainsString('locale=', route('projects.show', ['slug' => 'abc']));
    }

    public function test_english_route_generation_keeps_the_locale_prefix(): void
    {
        $this->assertSame(
            url('/en/cong-trinh/abc'),
            route('projects.show', ['locale' => 'en', 'slug' => 'abc'])
        );
    }

    public function test_other_query_parameters_are_preserved(): void
    {
        $url = route('search', ['q' => 'an', 'page' => 2]);

        $this->assertStringContainsString('/tim-kiem?', $url);
        $this->assertStringContainsString('q=an', $url);
        $this->assertStringContainsString('page=2', $url);
        $this->assertStringNotContainsString('locale=', $url);
    }

    public function test_rendered_pages_have_no_empty_locale_links(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringNotContainsString('?locale=', $html);
        $this->assertStringNotContainsString('&locale=', $html);
    }
}
