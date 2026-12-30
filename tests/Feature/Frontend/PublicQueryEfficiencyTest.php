<?php

namespace Tests\Feature\Frontend;

use App\Models\GuildUnion;
use App\Models\Media;
use App\Models\Menu;
use App\Models\Post;
use App\Services\SettingService;
use Illuminate\Cache\Events\CacheHit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class PublicQueryEfficiencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_layout_reads_settings_once_per_request_and_writes_invalidate_the_snapshot(): void
    {
        $settings = app(SettingService::class);
        $settings->set('header.top_text', 'First header', 'header');
        $settings->all();
        $hits = 0;
        Event::listen(CacheHit::class, function (CacheHit $event) use (&$hits) {
            if ($event->key === 'site_settings.all') {
                $hits++;
            }
        });

        $this->get(route('home'))->assertOk()->assertSee('First header');
        $this->assertSame(1, $hits);
        app(SettingService::class)->set('header.top_text', 'Second header', 'header');
        $this->assertSame('Second header', $settings->get('header.top_text'));
        $this->get(route('home'))->assertOk()->assertSee('Second header')->assertDontSee('First header');
        $this->assertSame(2, $hits);
    }

    public function test_home_batches_menus_and_reloads_the_latest_active_tree_on_the_next_request(): void
    {
        foreach (['older', 'visible', 'inactive'] as $name) {
            $menu = Menu::create(['title' => $name, 'location' => 'main', 'is_active' => $name !== 'inactive']);
            $menu->items()->create(['title' => 'menu-item-'.$name, 'type' => 'home', 'is_active' => true]);
            if ($name === 'visible') {
                $visible = $menu;
            }
        }

        DB::enableQueryLog();
        $this->get(route('home'))->assertOk()->assertSee('menu-item-visible')
            ->assertDontSee('menu-item-inactive')->assertDontSee('menu-item-older');
        $this->assertSame(1, $this->selectCount('menus'));
        DB::disableQueryLog();

        $visible->update(['is_active' => false]);
        $this->get(route('home'))->assertOk()->assertSee('menu-item-older')->assertDontSee('menu-item-visible');
    }

    public function test_archive_fetches_all_featured_media_together_and_never_renders_pending_news(): void
    {
        foreach (range(1, 6) as $index) {
            $media = Media::create(['path' => "assets/img/photo-$index.jpg", 'file_name' => "photo-$index.jpg"]);
            $this->postRecord("public-news-$index", ['featured_media_id' => $media->id]);
        }
        $this->postRecord('pending-news', ['status' => 'pending']);

        DB::enableQueryLog();
        $this->getJson(route('posts.index'))->assertOk()->assertJsonPath('total', 6)
            ->assertSee('public-news-6')->assertDontSee('pending-news');
        $this->assertSame(1, $this->selectCount('media'));
        DB::disableQueryLog();
    }

    public function test_paging_the_home_grid_keeps_the_same_published_slider_and_side_story_exclusions(): void
    {
        foreach (range(1, 8) as $index) {
            $this->postRecord("home-story-$index", ['published_at' => now()->subMinutes($index)]);
        }
        $this->postRecord('draft-story', ['status' => 'draft']);
        $this->postRecord('scheduled-story', ['published_at' => now()->addDay()]);

        foreach ([1, 2] as $page) {
            $this->get(route('home', ['news_page' => $page]))->assertOk()
                ->assertViewHas('heroPosts', fn ($posts) => $posts->count() === 6 && $posts->first()->slug === 'home-story-1')
                ->assertViewHas('sidePosts', fn ($posts) => $posts->pluck('slug')->all() === ['home-story-7', 'home-story-8'])
                ->assertViewHas('latestPosts', fn ($posts) => $posts->currentPage() === $page)
                ->assertDontSee('draft-story')->assertDontSee('scheduled-story');
        }
    }

    public function test_manual_search_previews_batch_only_each_unions_own_published_selection(): void
    {
        $first = $this->manualUnion('first');
        $second = $this->manualUnion('second');
        $firstPost = $this->postRecord('own-first', ['union_id' => $first->id]);
        $secondPost = $this->postRecord('own-second', ['union_id' => $second->id]);
        $pending = $this->postRecord('pending-first', ['union_id' => $first->id, 'status' => 'pending']);
        $first->selectedPosts()->attach($pending->id, ['sort_order' => 1]);
        $first->selectedPosts()->attach($secondPost->id, ['sort_order' => 2]);
        $first->selectedPosts()->attach($firstPost->id, ['sort_order' => 3]);
        $second->selectedPosts()->attach($secondPost->id, ['sort_order' => 1]);

        DB::enableQueryLog();
        $response = $this->getJson(route('guilds.ajax-search'))->assertOk();
        $this->assertSame(['own-first', 'own-second'], array_column($response->json('items'), 'preview_title'));
        $this->assertSame(1, collect(DB::getQueryLog())->filter(
            fn ($query) => str_contains($query['query'], 'union_selected_posts')
        )->count());
        DB::disableQueryLog();
    }

    private function manualUnion(string $slug): GuildUnion
    {
        return GuildUnion::create([
            'title' => $slug, 'name' => $slug, 'slug' => $slug, 'news_mode' => 'manual',
            'news_enabled' => true, 'is_active' => true,
        ]);
    }

    private function postRecord(string $slug, array $attributes): Post
    {
        return Post::create($attributes + [
            'title' => $slug, 'slug' => $slug, 'body' => 'Sample body', 'type' => 'news',
            'status' => 'published', 'published_at' => now()->subMinute(), 'is_active' => true,
        ]);
    }

    private function selectCount(string $table): int
    {
        return collect(DB::getQueryLog())->filter(
            fn ($query) => preg_match('/\bfrom\s+["\x60]?'.preg_quote($table, '/').'["\x60]?\s/i', $query['query'])
        )->count();
    }
}
