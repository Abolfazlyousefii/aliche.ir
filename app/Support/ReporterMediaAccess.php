<?php

namespace App\Support;

use App\Models\Media;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class ReporterMediaAccess
{
    public static function query(?User $user, ?Post $post = null): Builder
    {
        $query = Media::query();
        if (ContentUnionAccess::unionId($user) !== null) {
            $attached = [];
            if ($post && (int) $post->union_id === ContentUnionAccess::unionId($user)) {
                $attached = $post->mediaGallery()->pluck('media.id')->push($post->featured_media_id)->filter()->all();
            }
            $query->where(fn ($q) => $q->where('uploaded_by', $user->id)->orWhereIn('id', $attached));
        }
        return $query;
    }
}
