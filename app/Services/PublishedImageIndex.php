<?php

namespace App\Services;

use App\Models\ChamberMember;
use App\Models\Gallery;
use App\Models\GalleryImage;
use App\Models\GuildUnion;
use App\Models\Media;
use App\Models\Post;
use App\Models\SiteSetting;
use App\Support\PublicImageCache;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Rebuild a bounded allowlist from public model scopes, never from request data. */
final class PublishedImageIndex
{
    public static function register(Application $app): void
    {
        $index = new self;
        $invalidate = static function (Model $model) use ($index): void {
            if ($model instanceof Post && $model->exists && ! $model->wasRecentlyCreated
                && ! $model->wasChanged(['featured_image', 'featured_media_id', 'status', 'is_active', 'type', 'published_at', 'revision_of_id'])) {
                return;
            }
            DB::afterCommit(static function () use ($index): void {
                try {
                    $index->invalidate();
                } catch (Throwable $e) {
                    // A non-writable cache must not turn a committed admin edit into a 500.
                    report($e);
                }
            });
        };
        foreach ([Post::class, Media::class, GuildUnion::class, ChamberMember::class, Gallery::class, GalleryImage::class, SiteSetting::class] as $model) {
            $model::saved($invalidate);
            $model::deleted($invalidate);
        }

        if (! $app->runningInConsole()) {
            $app->terminating(static function () use ($index): void {
                if (request()->isMethod('GET') && request()->routeIs('home', 'posts.*', 'guilds.*', 'galleries.*', 'chamber-members.*')) {
                    try {
                        $index->refresh();
                    } catch (Throwable $e) {
                        // Only the optional optimization is affected. Laravel continues to serve the image.
                        report($e);
                    }
                }
            });
        }
    }

    public function refresh(): void
    {
        $file = storage_path().PublicImageCache::INDEX;
        if (@filemtime($file) >= time() - PublicImageCache::TTL) {
            return;
        }

        $this->withLock($file, LOCK_EX | LOCK_NB, function () use ($file): void {
            clearstatcache(true, $file);
            if (@filemtime($file) >= time() - PublicImageCache::TTL) {
                return;
            }
            $root = realpath(storage_path('app/public'));
            if (! $root || config('filesystems.disks.public.driver') !== 'local'
                || realpath(config('filesystems.disks.public.root')) !== $root) {
                return;
            }

            $allowed = [];
            foreach ($this->publicPaths() as $path) {
                if (! is_string($path) || ! PublicImageCache::eligible($path) || ! is_file($root.'/'.$path)) {
                    continue;
                }
                $allowed[$path] = true;
                foreach (config('media.variant_widths', []) as $width) {
                    $variant = preg_replace('/\.[^.]+$/', '-'.(int) $width.'w$0', $path);
                    if (PublicImageCache::eligible($variant) && is_file($root.'/'.$variant)) {
                        $allowed[$variant] = true;
                    }
                }
            }

            $json = json_encode($allowed, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
            $temp = $file.'.tmp';
            if (file_put_contents($temp, $json) === strlen($json)) {
                rename($temp, $file);
            }
        });
    }

    public function invalidate(): void
    {
        $file = storage_path().PublicImageCache::INDEX;
        $this->withLock($file, LOCK_EX, static function () use ($file): void {
            // Serialize with refresh: an older snapshot cannot reappear after a commit.
            if (is_file($file)) {
                unlink($file);
            }
        });
    }

    private function withLock(string $file, int $mode, callable $action): void
    {
        $lock = @fopen($file.'.lock', 'c');
        if (! $lock) {
            return;
        }
        try {
            if (flock($lock, $mode)) {
                $action();
            }
        } finally {
            fclose($lock);
        }
    }

    private function publicPaths(): iterable
    {
        $settings = SiteSetting::whereIn('key', ['site.site_logo', 'header.desktop_logo', 'header.header_logo'])->get()->keyBy('key');
        yield $settings->get('site.site_logo')?->value
            ?: $settings->get('header.desktop_logo')?->value
            ?: $settings->get('header.header_logo')?->value;

        $posts = Post::published()->editorial()->whereNull('revision_of_id')
            ->with('featuredMedia:id,disk,path')->latest('published_at')->limit(200)
            ->get(['id', 'featured_image', 'featured_media_id']);
        foreach ($posts as $post) {
            if (! $post->featuredMedia) {
                yield $post->featured_image;
            } elseif ($post->featuredMedia->disk === 'public') {
                yield $post->featuredMedia->path;
            }
        }

        foreach (GuildUnion::active()->get(['cover_image', 'logo']) as $union) {
            yield $union->cover_image;
            yield $union->logo;
        }
        yield from ChamberMember::where('is_active', true)->pluck('photo');

        $galleries = Gallery::published()->forHome()->orderBy('sort_order')
            ->latest('published_at')->limit(20)->get(['id', 'cover_image']);
        yield from $galleries->pluck('cover_image');
        yield from GalleryImage::whereIn('gallery_id', $galleries->modelKeys())->limit(100)->pluck('image');
    }
}
