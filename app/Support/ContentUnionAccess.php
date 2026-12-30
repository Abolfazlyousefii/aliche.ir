<?php

namespace App\Support;

use App\Models\Announcement;
use App\Models\Gallery;
use App\Models\GuildUnion;
use App\Models\Post;
use App\Models\User;
use App\Models\Video;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ContentUnionAccess
{
    public const MODULES = ['posts', 'announcements', 'galleries', 'videos'];

    public const PORTAL_PERMISSIONS = ['dashboard.view', 'posts.view', 'posts.create', 'posts.edit', 'media.view', 'media.upload', 'unions.view', 'unions.edit', 'union_members.view', 'union_members.create', 'union_members.edit'];

    public const PORTAL_ROUTES = [
        'admin.dashboard', 'admin.posts.*', 'admin.media.index', 'admin.media.picker', 'admin.media.store', 'admin.rich_text.upload',
        'admin.unions.index', 'admin.unions.show', 'admin.unions.edit', 'admin.unions.update',
        'admin.union_members.index', 'admin.union_members.show', 'admin.union_members.create', 'admin.union_members.store', 'admin.union_members.edit', 'admin.union_members.update',
        'admin.union_changes.index', 'admin.union_changes.show', 'admin.union_changes.file',
    ];

    public const REPORTER_ROUTES = [
        'admin.dashboard', 'admin.posts.*', 'admin.media.index',
        'admin.media.picker', 'admin.media.store', 'admin.rich_text.upload',
    ];

    public static function unionId(?User $user): ?int
    {
        if (! $user || $user->hasRole('super-admin')) {
            return null;
        }

        if ($user->union_id) {
            return (int) $user->union_id;
        }

        // An unassigned union expert must not become a central editor.
        return ($user->hasRole('union-expert') || $user->hasRole('union-reporter') || $user->hasRole('union-portal')) ? 0 : null;
    }

    public static function applies(Model $model): bool
    {
        return $model instanceof Post || $model instanceof Announcement
            || $model instanceof Gallery || $model instanceof Video;
    }

    public static function query(string $modelClass, ?User $user): Builder
    {
        $query = $modelClass::query();
        $unionId = self::unionId($user);

        if ($unionId !== null && self::applies($query->getModel())) {
            $query->where($query->getModel()->qualifyColumn('union_id'), $unionId);
        }

        return $query;
    }

    public static function unions(?User $user): Builder
    {
        $unionId = self::unionId($user);

        return GuildUnion::query()->when($unionId !== null, fn (Builder $query) => $query->whereKey($unionId));
    }

    public static function authorize(Model $model, ?User $user): void
    {
        $unionId = self::unionId($user);

        if ($unionId !== null && self::applies($model)) {
            abort_unless($unionId > 0 && (int) $model->union_id === $unionId, 403, 'این محتوا متعلق به اتحادیه شما نیست.');
        }
    }
}
