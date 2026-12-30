<?php

namespace App\Http\Middleware;

use App\Models\Gallery;
use App\Models\User;
use App\Support\ContentUnionAccess;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminContentAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $request->is('admin', 'admin/*') || ! $user) {
            return $next($request);
        }

        // Recheck the database so an existing session cannot bypass deactivation.
        abort_unless(User::query()->whereKey($user->id)->where('is_active', true)->exists(), 403, 'حساب کاربری شما غیرفعال است.');

        if ($user->hasRole('union-reporter') && ! $user->hasRole('super-admin')) {
            abort_unless($request->routeIs(...ContentUnionAccess::REPORTER_ROUTES), 403, 'این حساب فقط به بخش اخبار اتحادیه دسترسی دارد.');
        }

        if ($user->hasRole('union-portal') && ! $user->hasRole('super-admin')) {
            abort_unless($user->union_id && $request->routeIs(...ContentUnionAccess::PORTAL_ROUTES), 403);
            if ($request->routeIs('admin.unions.update', 'admin.union_members.store', 'admin.union_members.update')) {
                if ($request->filled('union_id')) {
                    abort_unless(filter_var($request->input('union_id'), FILTER_VALIDATE_INT) === (int) $user->union_id, 403);
                }
                foreach ($request->all() as $field => $id) {
                    if (str_ends_with($field, '_media_id') && filled($id)) {
                        $target = $request->route('union') ?? $request->route('union_member');
                        $imageField = substr($field, 0, -9);
                        $existingPath = $target instanceof Model ? $target->getAttribute($imageField) : null;
                        $ownedTarget = $target instanceof \App\Models\GuildUnion
                            ? (int) $target->id === (int) $user->union_id
                            : ($target instanceof \App\Models\UnionMember && (int) $target->union_id === (int) $user->union_id);
                        $existing = $ownedTarget && filled($existingPath) && is_scalar($id)
                            && \App\Models\Media::whereKey($id)->where('path', $existingPath)->exists();
                        abort_unless(is_scalar($id) && ($existing || \App\Support\ReporterMediaAccess::query($user)->whereKey($id)->exists()), 403, 'انتخاب تصویر دیگران مجاز نیست.');
                    }
                }
            }
        }

        if (ContentUnionAccess::unionId($user) !== null && $request->routeIs('admin.posts.store', 'admin.posts.update')) {
            $post = $request->route('post');
            $mediaQuery = \App\Support\ReporterMediaAccess::query($user, $post instanceof \App\Models\Post ? $post : null);
            $errors = [];
            foreach (['featured_media_id' => [$request->input('featured_media_id')], 'gallery_media_ids' => (array) $request->input('gallery_media_ids', [])] as $field => $ids) {
                foreach ($ids as $index => $id) {
                    if (filled($id) && ! (clone $mediaQuery)->whereKey($id)->exists()) {
                        $errors[$field === 'featured_media_id' ? $field : $field.'.'.$index] = 'انتخاب تصویر دیگران مجاز نیست.';
                    }
                }
            }
            if ($errors) {
                throw \Illuminate\Validation\ValidationException::withMessages($errors);
            }
            if (! $user->hasPermission('posts.publish')) {
                $request->merge([
                    'homepage_position' => $post?->homepage_position ?? 'normal',
                    'is_important' => $post?->is_important ?? false,
                    'sort_order' => $post?->sort_order ?? 0,
                    'featured_order' => $post?->featured_order ?? 0,
                    'published_at' => $post?->published_at?->toDateTimeString(),
                ]);
            }
        }

        foreach ($request->route()?->parameters() ?? [] as $parameter) {
            if ($parameter instanceof Model) {
                ContentUnionAccess::authorize($parameter, $user);
            }
        }

        $unionId = ContentUnionAccess::unionId($user);
        $routeParts = explode('.', (string) $request->route()?->getName());

        if ($unionId !== null && $request->routeIs('admin.galleries.sort')) {
            $ids = $request->input('items', []);
            abort_unless(is_array($ids) && collect($ids)->every(fn ($id) => filter_var($id, FILTER_VALIDATE_INT) !== false), 403);
            $ids = array_unique($ids);
            abort_unless($unionId > 0 && ContentUnionAccess::query(Gallery::class, $user)->whereKey($ids)->count() === count($ids), 403);
        }

        if ($unionId !== null && ($routeParts[0] ?? '') === 'admin'
            && in_array($routeParts[1] ?? '', ContentUnionAccess::MODULES, true)
            && in_array($routeParts[2] ?? '', ['store', 'update'], true)) {
            abort_unless($unionId > 0, 403, 'ابتدا باید اتحادیه حساب کاربری مشخص شود.');
            $submitted = $request->input('union_id');

            if (filled($submitted)) {
                abort_unless(filter_var($submitted, FILTER_VALIDATE_INT) === $unionId, 403, 'انتخاب اتحادیه دیگر مجاز نیست.');
            }

            $request->merge(['union_id' => $unionId]);
        }

        return $next($request);
    }
}
