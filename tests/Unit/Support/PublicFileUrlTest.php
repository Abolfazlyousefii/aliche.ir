<?php

namespace Tests\Unit\Support;

use App\Support\PublicFileUrl;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PublicFileUrlTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config()->set('filesystems.disks.public.url', '/storage');
    }

    public function test_plain_storage_path_uses_the_canonical_public_media_prefix(): void
    {
        $url = PublicFileUrl::make('posts/featured/example.jpg');

        $this->assertSame('/storage/posts/featured/example.jpg', parse_url($url, PHP_URL_PATH));
        $this->assertStringNotContainsString('/media/posts/', $url);
    }

    public function test_canonical_media_directory_is_not_mistaken_for_the_legacy_media_url(): void
    {
        $this->assertSame('media/2026/08/example.webp', PublicFileUrl::normalizeStoragePath('media/2026/08/example.webp'));
        $this->assertSame('/storage/media/2026/08/example.webp', parse_url(PublicFileUrl::make('media/2026/08/example.webp'), PHP_URL_PATH));
    }

    #[DataProvider('localPathProvider')]
    public function test_local_media_variants_normalize_to_one_storage_path(string $input): void
    {
        $this->assertSame('posts/featured/example.jpg', PublicFileUrl::normalizeStoragePath($input));
        $this->assertSame('/storage/posts/featured/example.jpg', parse_url(PublicFileUrl::make($input), PHP_URL_PATH));
    }

    public static function localPathProvider(): array
    {
        return [
            ['posts/featured/example.jpg'],
            ['/storage/posts/featured/example.jpg'],
            ['/media-files/posts/featured/example.jpg'],
            ['/media/posts/featured/example.jpg'],
            ['/uploaded-media/posts/featured/example.jpg'],
        ];
    }

    public function test_legacy_application_url_is_rewritten_but_external_url_is_untouched(): void
    {
        $legacy = 'https://aliche.ir/media/posts/featured/example.jpg';
        $external = 'https://example.org/image.jpg';

        $this->assertSame('/storage/posts/featured/example.jpg', parse_url(PublicFileUrl::make($legacy), PHP_URL_PATH));
        $this->assertSame('posts/featured/example.jpg', PublicFileUrl::sameApplicationStoragePath($legacy));
        $this->assertSame($external, PublicFileUrl::make($external));
        $this->assertNull(PublicFileUrl::sameApplicationStoragePath($external));
    }

    public function test_responsive_sources_keep_the_original_and_only_existing_local_variants(): void
    {
        $disk = Storage::fake('public', ['url' => '/storage']);
        $disk->put('media/test-hero.webp', 'original');
        $disk->put('media/test-hero-400w.webp', 'small');
        $path = 'https://otaghasnafgorgan.ir/storage/media/test-hero.webp';

        $this->assertSame('/storage/media/test-hero-400w.webp 400w', PublicFileUrl::srcset($path));
        $this->assertSame('/storage/media/test-hero-400w.webp 400w, /storage/media/test-hero.webp 1488w',
            PublicFileUrl::responsiveSrcset($path, 1488));
        $this->assertNull(PublicFileUrl::responsiveSrcset('https://example.org/storage/media/test-hero.webp', 1488));
        $this->assertNull(PublicFileUrl::responsiveSrcset('//example.org/storage/media/test-hero.webp', 1488));
        $this->assertNull(PublicFileUrl::responsiveSrcset('media/no-variant.webp', 640));
        $this->assertNull(PublicFileUrl::responsiveSrcset('media/test-hero.gif'));
    }

    public function test_legacy_images_without_media_dimensions_use_the_local_header(): void
    {
        if (! function_exists('imagecreatetruecolor')) {
            $this->markTestSkipped('GD is required for the image fixture.');
        }

        $disk = Storage::fake('public', ['url' => '/storage']);
        $disk->put('media/legacy-hero.png', UploadedFile::fake()->image('legacy.png', 940, 530)->getContent());
        $disk->put('media/legacy-hero-800w.png', 'medium');

        $this->assertSame('/storage/media/legacy-hero-800w.png 800w, /storage/media/legacy-hero.png 940w',
            PublicFileUrl::responsiveSrcset('/media-files/media/legacy-hero.png'));
    }
}
