<?php

namespace Tests\Feature;

use App\Models\GuildUnion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsAdminPayloads;
use Tests\TestCase;

class PhaseOnePublicPresentationTest extends TestCase
{
    use RefreshDatabase;
    use BuildsAdminPayloads;

    public function test_home_displays_union_news_date_in_jalali_format(): void
    {
        $union = GuildUnion::create(['title' => 'اتحادیه آزمون', 'name' => 'اتحادیه آزمون', 'slug' => 'phase-one-union', 'is_active' => true]);
        $post = $this->publishedPost(['title' => 'خبر آزمون تاریخ', 'slug' => 'phase-one-news', 'union_id' => $union->id, 'published_at' => '2026-10-07 12:00:00']);
        $response = $this->get(route('home'))->assertOk();
        preg_match('/<div class="home-union-news__meta">(.*?)<\/div>/s', $response->getContent(), $matches);
        $this->assertNotEmpty($matches);
        $this->assertStringContainsString(jalali_date($post->published_at), $matches[1]);
        $this->assertStringNotContainsString('2026/10/07', $matches[1]);
    }

    public function test_empty_members_section_does_not_instruct_public_visitors_to_use_admin(): void
    {
        $this->get(route('home'))->assertOk()
            ->assertDontSee('از بخش «اعضای اتاق اصناف» در پنل مدیریت')
            ->assertSee('اطلاعات اعضای هیئت‌مدیره پس از تکمیل');
    }
}
