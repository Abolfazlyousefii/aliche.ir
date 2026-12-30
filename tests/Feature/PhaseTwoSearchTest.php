<?php

namespace Tests\Feature;

use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhaseTwoSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_header_json_search_returns_published_news_without_private_content(): void
    {
        foreach ([
            ['visible', 'published', true, now()->subMinute()],
            ['draft', 'draft', true, now()->subMinute()],
            ['future', 'published', true, now()->addDay()],
            ['inactive', 'published', false, now()->subMinute()],
        ] as [$slug, $status, $active, $date]) {
            Post::query()->create(['title' => 'مشاغل '.$slug, 'slug' => $slug, 'body' => 'متن خبر', 'type' => 'news', 'status' => $status, 'is_active' => $active, 'published_at' => $date]);
        }

        $response = $this->getJson(route('search', ['q' => 'مشاغل']));
        $response->assertOk()->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.title', 'مشاغل visible')
            ->assertJsonPath('items.0.url', route('posts.show', 'visible'));
        $this->assertArrayNotHasKey('body', $response->json('items.0'));
    }

    public function test_header_json_search_handles_empty_and_invalid_queries(): void
    {
        $this->getJson(route('search', ['q' => '']))->assertOk()->assertExactJson(['items' => []]);
        $this->getJson(route('search', ['q' => 'م']))->assertOk()->assertExactJson(['items' => []]);
        $this->getJson(route('search', ['q' => str_repeat('م', 101)]))->assertUnprocessable()->assertJsonValidationErrors('q');
    }

    public function test_html_search_still_finds_the_same_published_news(): void
    {
        Post::query()->create(['title' => 'مشاغل منتشرشده', 'slug' => 'published-search', 'body' => 'خبر', 'type' => 'news', 'status' => 'published', 'is_active' => true, 'published_at' => now()->subMinute()]);
        $this->get(route('search', ['q' => 'مشاغل']))->assertOk()->assertSee('مشاغل منتشرشده')->assertSee(route('posts.show', 'published-search'));
    }
}
