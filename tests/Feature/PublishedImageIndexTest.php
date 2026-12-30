<?php

namespace Tests\Feature;

use App\Models\GuildUnion;
use App\Models\Media;
use App\Models\SiteSetting;
use App\Services\PublishedImageIndex;
use App\Support\PublicImageCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\Concerns\BuildsAdminPayloads;
use Tests\TestCase;

class PublishedImageIndexTest extends TestCase
{
    use BuildsAdminPayloads, RefreshDatabase;

    private string $fixture;
    private string $originalStorage;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalStorage = storage_path();
        $this->fixture = storage_path('framework/testing/image-index-'.Str::uuid());
        $this->app->useStoragePath($this->fixture);
        File::ensureDirectoryExists(storage_path('framework/cache'));
        config(['filesystems.disks.public.root' => storage_path('app/public')]);
        PublishedImageIndex::register($this->app);
    }

    protected function tearDown(): void
    {
        $this->app->useStoragePath($this->originalStorage);
        File::deleteDirectory($this->fixture);
        parent::tearDown();
    }

    private function image(string $folder = 'media'): string
    {
        $path = $folder.'/2026/12/'.Str::uuid().'.png';
        $name = storage_path('app/public/'.$path);
        File::ensureDirectoryExists(dirname($name));
        file_put_contents($name, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='));

        return $path;
    }

    public function test_index_tracks_current_public_images_and_revokes_after_unpublishing(): void
    {
        $photo = $this->image();
        $variant = str_replace('.png', '-400w.png', $photo);
        copy(storage_path('app/public/'.$photo), storage_path('app/public/'.$variant));
        $feature = Media::create(['file_name' => basename($photo), 'path' => $photo, 'disk' => 'public', 'mime_type' => 'image/png']);
        $post = $this->publishedPost(['featured_media_id' => $feature->id]);
        $draft = $this->image();
        $this->publishedPost(['status' => 'pending', 'featured_image' => $draft]);
        $future = $this->image();
        $this->publishedPost(['published_at' => now()->addDay(), 'featured_image' => $future]);
        $logo = $this->image('settings/site');
        SiteSetting::create(['key' => 'site.site_logo', 'value' => $logo, 'group' => 'site']);
        $inactive = $this->image('unions/logos');
        GuildUnion::create(['name' => 'Hidden', 'title' => 'Hidden', 'slug' => 'hidden', 'logo' => $inactive, 'is_active' => false]);
        $index = new PublishedImageIndex;
        $index->refresh();

        foreach ([$logo, $photo, $variant] as $path) {
            $hit = PublicImageCache::resolve('/storage/'.$path, $this->fixture);
            $this->assertNotNull($hit);
            $this->assertSame('image/png', $hit[1]);
            fclose($hit[0]);
        }
        foreach ([$draft, $future, $inactive, $this->image()] as $path) {
            $this->assertNull(PublicImageCache::resolve('/storage/'.$path, $this->fixture));
        }

        $post->update(['status' => 'archived']);
        $this->assertFileDoesNotExist(storage_path().PublicImageCache::INDEX);
        $index->refresh();
        $this->assertNull(PublicImageCache::resolve('/storage/'.$photo, $this->fixture));
    }

    public function test_non_images_untrusted_paths_and_expired_index_fall_back_to_laravel(): void
    {
        $image = $this->image('posts/featured');
        $bad = $this->image();
        file_put_contents(storage_path('app/public/'.$bad), 'not an image');
        $private = $this->image('union-members/attachments');
        $file = storage_path().PublicImageCache::INDEX;
        file_put_contents($file, json_encode(array_fill_keys([$image, $bad, $private], true)));
        foreach ([$private, $bad, '../'.$image, '%2e%2e/'.$image, $image.'.php', $image.'/extra'] as $path) {
            $this->assertNull(PublicImageCache::resolve('/storage/'.$path, $this->fixture));
        }
        touch($file, time() - PublicImageCache::TTL - 10);
        clearstatcache();
        $this->assertNull(PublicImageCache::resolve('/storage/'.$image, $this->fixture));
    }
}
