<?php

namespace Tests\Feature;

use App\Models\Commission;
use App\Models\CommissionSession;
use App\Models\Media;
use App\Models\TourismPlace;
use App\Services\LinkResolverService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhaseThreeSafetyTest extends TestCase
{
    use RefreshDatabase;

    public function test_deletion_keeps_a_tourism_gallery_image_and_its_file(): void
    {
        Storage::fake('public');
        $this->signInAsSuperAdmin();
        $path = 'tourism/gallery/shared-image.jpg';
        Storage::disk('public')->put($path, 'test image');
        $media = Media::create(['path' => $path, 'disk' => 'public', 'file_name' => 'shared-image.jpg']);
        TourismPlace::create(['title' => 'آزمون', 'slug' => 'phase-three-gallery', 'gallery' => [['path' => $path]], 'status' => 'draft', 'is_active' => false]);

        $this->delete(route('admin.media.destroy', $media))->assertSessionHas('error');
        $this->assertModelExists($media);
        Storage::disk('public')->assertExists($path);
    }

    public function test_commission_session_json_image_is_protected(): void
    {
        $media = Media::create(['path' => 'sessions/images/shared.jpg', 'disk' => 'public', 'file_name' => 'shared.jpg']);
        $commission = Commission::create(['title' => 'آزمون', 'slug' => 'phase-three-session', 'status' => 'draft']);
        CommissionSession::create(['commission_id' => $commission->id, 'title' => 'جلسه', 'images' => [['path' => '/storage/'.$media->path]], 'status' => 'draft']);
        $this->assertTrue($media->inUse());
    }

    public function test_unused_image_is_not_marked_as_used(): void
    {
        $media = Media::create(['path' => 'unused/image.jpg', 'disk' => 'public', 'file_name' => 'image.jpg']);
        $this->assertFalse($media->inUse());
    }

    public function test_custom_menu_links_reject_executable_and_ambiguous_urls(): void
    {
        $resolver = app(LinkResolverService::class);
        foreach (['javascript:alert(1)', 'data:text/html,test', 'ftp://example.org/file', '//evil.test/path', '/\\evil.test/path', "java\nscript:alert(1)"] as $url) {
            $this->assertSame('#', $resolver->resolve('custom', null, $url), $url);
        }
    }

    public function test_custom_menu_links_preserve_supported_destinations(): void
    {
        $resolver = app(LinkResolverService::class);
        foreach (['https://example.org/path?q=1#intro', '/contact', '#intro', 'tel:01712345678', 'mailto:info@example.org'] as $url) {
            $this->assertSame($url, $resolver->resolve('custom', null, $url));
        }
    }

    public function test_system_links_reject_browser_ambiguous_paths(): void
    {
        foreach (['/\\evil.test/path', "/\t/evil.test/path", '//evil.test/path', 'javascript:alert(1)'] as $url) {
            $this->assertNull(\App\Models\System::normalizePublicLink($url));
        }
    }
}
