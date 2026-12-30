<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Category;
use App\Models\ChamberMember;
use App\Models\Commission;
use App\Models\ElectronicService;
use App\Models\Gallery;
use App\Models\GuildUnion;
use App\Models\HomeSection;
use App\Models\Post;
use App\Models\System;
use App\Models\TourismPlace;
use App\Models\Video;
use App\Services\AdvertisementService;
use App\Services\MenuService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function latestNews(): JsonResponse
    {
        $latestPosts = $this->latestPosts();

        return response()->json([
            'html' => view('frontend.home.partials.latest-news-grid', compact('latestPosts'))->render(),
            'current_page' => $latestPosts->currentPage(),
            'last_page' => $latestPosts->lastPage(),
            'has_previous' => $latestPosts->onFirstPage() === false,
            'has_next' => $latestPosts->hasMorePages(),
            'previous_url' => $latestPosts->previousPageUrl(),
            'next_url' => $latestPosts->nextPageUrl(),
        ]);
    }

    public function index(AdvertisementService $advertisementService, MenuService $menus): View
    {
        // Keep the visibility of all saved sections, not just active ones.
        // A missing legacy section defaults to visible for compatibility.
        $allSections = HomeSection::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();
        $sectionVisibility = $allSections->pluck('is_active', 'key')->all();
        $sections = $allSections->filter(fn (HomeSection $section) => $section->is_active)->values();

        $latestPosts = $this->latestPosts();

        // The slider and first news page use the same six published posts.
        // Exclude all six from the side stories even though only five are shown.
        $heroPosts = $latestPosts->onFirstPage()
            ? $latestPosts->getCollection()
            : Post::query()
                ->published()
                ->editorial()
                ->with(['category:id,title', 'featuredMedia'])
                ->latest('published_at')
                ->latest('id')
                ->take(6)
                ->get();

        // Keep the hero usable in legacy databases where old posts may not have a news type.
        if ($heroPosts->isEmpty()) {
            $heroPosts = Post::query()
                ->published()
                ->with(['category:id,title', 'featuredMedia'])
                ->latest('published_at')
                ->latest('id')
                ->take(5)
                ->get();
        }

        $sidePosts = Post::query()
            ->published()
            ->editorial()
            ->where('homepage_position', 'featured')
            ->whereNotIn('id', $heroPosts->pluck('id'))
            ->with('featuredMedia')
            ->latest('published_at')
            ->latest('id')
            ->take(2)
            ->get();

        if ($sidePosts->isEmpty()) {
            $sidePosts = Post::query()
                ->published()
                ->editorial()
                ->whereNotIn('id', $heroPosts->pluck('id'))
                ->with('featuredMedia')
                ->latest('published_at')
                ->latest('id')
                ->take(2)
                ->get();
        }

        $announcements = Announcement::query()
            ->published()
            ->shownOnHome()
            ->with('category:id,title')
            ->orderBy('sort_order')
            ->latest('published_at')
            ->take($this->sectionLimit($sections, 'announcements', 5))
            ->get();

        if ($announcements->isEmpty()) {
            $announcements = Announcement::query()
                ->published()
                ->with('category:id,title')
                ->orderBy('sort_order')
                ->latest('published_at')
                ->take($this->sectionLimit($sections, 'announcements', 5))
                ->get();
        }

        $importantAnnouncements = $announcements->where('is_important', true)->values();
        if ($importantAnnouncements->isEmpty()) {
            $importantAnnouncements = $announcements;
        }

        // The homepage union section needs one latest union-related story plus
        // the active union directory. Keep both queries bounded to rendered fields.
        $featuredUnionNews = Post::query()
            ->published()
            ->editorial()
            ->whereNotNull('union_id')
            ->select([
                'id',
                'title',
                'slug',
                'excerpt',
                'featured_image',
                'featured_media_id',
                'union_id',
                'published_at',
            ])
            ->with([
                'union:id,title,slug',
                'featuredMedia',
            ])
            ->latest('published_at')
            ->latest('id')
            ->first();

        $homeUnions = GuildUnion::query()
            ->active()
            ->select([
                'id',
                'title',
                'name',
                'slug',
                'logo',
            ])
            ->orderBy('title')
            ->orderBy('id')
            ->get();

        $electronicServices = ElectronicService::query()
            ->published()
            ->orderBy('sort_order')
            ->latest('published_at')
            ->take($this->sectionLimit($sections, 'electronic_services', 6))
            ->get();

        $systems = System::query()
            ->published()
            ->orderBy('sort_order')
            ->latest('published_at')
            ->take($this->sectionLimit($sections, 'systems', 6))
            ->get();

        $latestGalleries = Gallery::query()
            ->published()
            ->forHome()
            ->with('images:id,gallery_id,image,sort_order')
            ->orderBy('sort_order')
            ->latest('published_at')
            ->take(min(8, $this->sectionLimit($sections, 'galleries', 8)))
            ->get();

        $latestVideos = Video::query()
            ->published()
            ->orderBy('sort_order')
            ->latest('published_at')
            ->take(min(5, $this->sectionLimit($sections, 'videos', 5)))
            ->get();

        $tourismLimit = $this->sectionLimit($sections, 'tourism', 4);
        $tourismCategories = $this->tourismCategories();
        $tourismPanels = $this->tourismPanelsByCategory($tourismCategories, $tourismLimit);

        $commissions = Commission::query()
            ->published()
            ->with(['activeTasks'])
            ->orderBy('sort_order')
            ->latest('published_at')
            ->take(min(8, $this->sectionLimit($sections, 'commissions', 8)))
            ->get();

        $chamberMembers = ChamberMember::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->take(6)
            ->get();

        $advertisementPosition = (string) (data_get($sections->firstWhere('key', 'advertisements')?->settings, 'position') ?: 'home_top');
        $sidebarAdvertisements = $advertisementService->getByPosition($advertisementPosition, 4);
        $bannerAdvertisements = $advertisementPosition === 'home_middle'
            ? $sidebarAdvertisements
            : $advertisementService->getByPosition('home_middle', 4);

        if ($bannerAdvertisements->isEmpty()) {
            $bannerAdvertisements = $advertisementPosition === 'home_top'
                ? $sidebarAdvertisements
                : $advertisementService->getByPosition('home_top', 4);
        }

        if ($sidebarAdvertisements->isEmpty() || $bannerAdvertisements->isEmpty()) {
            $fallback = $advertisementService->getDisplayable(4);
            $sidebarAdvertisements = $sidebarAdvertisements->isEmpty() ? $fallback : $sidebarAdvertisements;
            $bannerAdvertisements = $bannerAdvertisements->isEmpty() ? $fallback : $bannerAdvertisements;
        }

        $quickMenuItems = $menus->items('quick');
        $homeSections = $sections;
        $homeAdvertisements = $bannerAdvertisements;

        return view('frontend.home', compact(
            'sectionVisibility',
            'sections',
            'latestPosts',
            'heroPosts',
            'sidePosts',
            'importantAnnouncements',
            'announcements',
            'featuredUnionNews',
            'homeUnions',
            'electronicServices',
            'latestGalleries',
            'latestVideos',
            'tourismPanels',
            'systems',
            'commissions',
            'chamberMembers',
            'homeAdvertisements',
            'sidebarAdvertisements',
            'bannerAdvertisements',
            'quickMenuItems',
            'homeSections',
        ));
    }

    private function latestPosts()
    {
        return Post::query()
            ->published()
            ->editorial()
            ->with(['category:id,title', 'featuredMedia'])
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(6, ['*'], 'news_page')
            ->withQueryString();
    }

    private function tourismCategories(): Collection
    {
        return Category::query()
            ->active()
            ->where('type', 'tourism')
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get();
    }

    private function tourismPanelsByCategory(Collection $categories, int $limit): Collection
    {
        $panels = $categories->mapWithKeys(function (Category $category) use ($limit) {
            // Older attractions have only tourism_type. Resolve those into
            // their canonical category without overriding an explicit category.
            $legacyType = collect(TourismPlace::TYPES)->first(
                fn (string $type) => $category->slug === 'tourism-'.$type
            );

            return [
                'tourism-category-'.$category->id => [
                    'label' => $category->title,
                    'items' => TourismPlace::query()
                        ->published()
                        ->where(function ($query) use ($category, $legacyType) {
                            $query->where('category_id', $category->id);
                            if ($legacyType !== null) {
                                $query->orWhere(fn ($legacy) => $legacy
                                    ->whereDoesntHave('category')
                                    ->where('tourism_type', $legacyType));
                            }
                        })
                        ->orderBy('sort_order')
                        ->latest('published_at')
                        ->take($limit)
                        ->get()
                        ->each(fn (TourismPlace $place) => $place->setRelation(
                            'category',
                            (int) $place->category_id === (int) $category->id ? $category : null
                        )),
                ],
            ];
        })->filter(fn (array $panel) => $panel['items']->isNotEmpty());

        if ($panels->isNotEmpty()) {
            return $panels;
        }

        return collect([
            'tourism-all' => [
                'label' => 'همه جاذبه‌ها',
                'items' => TourismPlace::query()
                    ->published()
                    ->with('category')
                    ->orderBy('sort_order')
                    ->latest('published_at')
                    ->take($limit)
                    ->get(),
            ],
        ])->filter(fn (array $panel) => $panel['items']->isNotEmpty());
    }

    private function sectionLimit(Collection $sections, string $key, int $default): int
    {
        $settings = $sections->firstWhere('key', $key)?->settings ?? [];

        return max(1, (int) ($settings['limit'] ?? $default));
    }
}
