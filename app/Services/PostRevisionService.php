<?php

namespace App\Services;

use App\Models\Post;
use App\Models\User;
use App\Support\ContentUnionAccess;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PostRevisionService
{
    private const CONTENT = [
        'title', 'excerpt', 'body', 'featured_image', 'featured_media_id', 'category_id',
        'type', 'meta_title', 'meta_description', 'meta_keywords',
    ];

    public function fingerprint(Post $post): string
    {
        return hash('sha256', json_encode([
            $post->only(array_merge(self::CONTENT, ['slug', 'union_id', 'status'])),
            $post->galleries()->orderBy('id')->get(['image', 'caption', 'sort_order'])->toArray(),
            $post->mediaGallery()->orderBy('media.id')->pluck('media.id')->all(),
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    }

    public function draft(Post $original, User $user, array &$galleryMap = []): Post
    {
        ContentUnionAccess::authorize($original, $user);
        $draft = $original->replicate();
        $draft->forceFill([
            'revision_of_id' => $original->id,
            'revision_base_hash' => $this->fingerprint($original),
            'slug' => 'revision-'.Str::uuid(), 'status' => 'draft',
            'created_by' => $user->id, 'approved_by' => null, 'rejected_reason' => null,
            'views_count' => 0,
        ])->save();
        foreach ($original->galleries as $image) {
            $copy = $draft->galleries()->create($image->only(['image', 'caption', 'sort_order']));
            $galleryMap[$image->id] = $copy->id;
        }
        $draft->mediaGallery()->sync($original->mediaGallery->mapWithKeys(fn ($media) => [$media->id => ['sort_order' => $media->pivot->sort_order]])->all());
        return $draft;
    }

    public function publish(Post $revision, User $user): Post
    {
        abort_unless($user->hasPermission('posts.publish'), 403);
        ContentUnionAccess::authorize($revision, $user);
        return DB::transaction(function () use ($revision, $user) {
            $revision = Post::lockForUpdate()->findOrFail($revision->id);
            $original = Post::lockForUpdate()->findOrFail($revision->revision_of_id);
            ContentUnionAccess::authorize($original, $user);
            if (! $revision->canBePublished() || (int) $original->union_id !== (int) $revision->union_id
                || ! hash_equals((string) $revision->revision_base_hash, $this->fingerprint($original))) {
                throw ValidationException::withMessages(['revision' => 'نسخه اصلی تغییر کرده یا این اصلاحیه بسته شده است؛ ابتدا نسخه جدید را بررسی و اصلاحیه تازه ثبت کنید.']);
            }
            $original->fill($revision->only(self::CONTENT));
            $original->forceFill(['status' => 'published', 'approved_by' => $user->id, 'rejected_reason' => null])->save();
            $original->galleries()->delete();
            foreach ($revision->galleries as $image) {
                $original->galleries()->create($image->only(['image', 'caption', 'sort_order']));
            }
            $original->mediaGallery()->sync($revision->mediaGallery->mapWithKeys(fn ($media) => [$media->id => ['sort_order' => $media->pivot->sort_order]])->all());
            $revision->forceFill(['status' => 'archived', 'approved_by' => $user->id])->save();
            app(DailyNewsService::class)->forgetFor(now()->startOfDay());
            return $original;
        });
    }
}
