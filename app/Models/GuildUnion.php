<?php

namespace App\Models;

use App\Support\UnionIcon;

use App\Support\PublicFileUrl;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class GuildUnion extends Model
{
    use HasFactory;

    public const TYPE_PRODUCTION = 'production';
    public const TYPE_DISTRIBUTION = 'distribution';
    public const TYPE_SERVICE = 'service';
    public const TYPE_SPECIALIZED = 'specialized';

    protected $table = 'unions';

    protected $fillable = [
        'name',
        'title',
        'slug',
        'logo',
        'cover_image',
        'description',
        'short_description',
        'address',
        'phone',
        'mobile',
        'email',
        'website',
        'manager_name',
        'manager_position',
        'manager_description',
        'executive_name',
        'executive_position',
        'executive_image',
        'union_type',
        'union_type_id',
        'category_id',
        'manager_image',
        'working_hours',
        'social_links',
        'settings',
        'news_mode',
        'president_buttons',
        'price_list_mode',
        'price_list_image',
        'complaint_enabled',
        'congratulations_enabled',
        'news_enabled',
        'announcements_enabled',
        'gallery_enabled',
        'videos_enabled',
        'members_enabled',
        'services_enabled',
        'is_active',
        'sort_order',
        'meta_title',
        'meta_description',
        'meta_keywords',
    ];

    protected function casts(): array
    {
        return [
            'social_links' => 'array',
            'settings' => 'array',
            'president_buttons' => 'array',
            'complaint_enabled' => 'boolean',
            'congratulations_enabled' => 'boolean',
            'news_enabled' => 'boolean',
            'announcements_enabled' => 'boolean',
            'gallery_enabled' => 'boolean',
            'videos_enabled' => 'boolean',
            'members_enabled' => 'boolean',
            'services_enabled' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public static function socialLinkLabels(): array
    {
        return [
            'instagram' => 'اینستاگرام',
            'telegram' => 'تلگرام',
            'whatsapp' => 'واتساپ',
            'eitaa' => 'ایتا',
            'bale' => 'بله',
            'rubika' => 'روبیکا',
            'website' => 'وب‌سایت',
        ];
    }

    public static function safeActionUrl(?string $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        if (str_starts_with($value, '/') && ! str_starts_with($value, '//')) {
            return $value;
        }

        if (str_starts_with($value, '#')) {
            return $value;
        }

        $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https', 'mailto', 'tel'], true) ? $value : null;
    }

    public static function priceListModeLabels(): array
    {
        return [
            'table' => 'جدول نرخنامه',
            'image' => 'عکس نرخنامه',
        ];
    }

    public function getPriceListModeLabelAttribute(): string
    {
        return self::priceListModeLabels()[$this->price_list_mode] ?? 'جدول نرخنامه';
    }

    public static function sectionDefaults(): array
    {
        return [
            'show_manager' => true,
            'show_board_members' => true,
            'show_commissions' => true,
            'show_commission_tasks' => true,
            'show_rules' => true,
            'show_news_slider' => true,
            'show_news' => true,
            'show_articles' => true,
            'show_prices' => false,
            'show_complaint' => true,
            'show_minutes' => true,
            'show_education' => true,
            'show_announcements' => true,
            'show_congratulation_messages' => true,
            'show_gallery' => true,
            'show_videos' => true,
            'show_contact' => true,
            'show_social_links' => true,
        ];
    }

    public static function sectionLabels(): array
    {
        return [
            'show_manager' => 'نمایش رئیس اتحادیه',
            'show_board_members' => 'نمایش اعضای هیئت مدیره',
            'show_commissions' => 'نمایش کمیسیون‌ها',
            'show_commission_tasks' => 'نمایش وظایف کمیسیون‌ها',
            'show_rules' => 'نمایش قوانین و دستورالعمل‌ها',
            'show_news' => 'نمایش اخبار اتحادیه',
            'show_articles' => 'نمایش مقاله‌ها',
            'show_prices' => 'نمایش نرخ‌نامه',
            'show_complaint' => 'نمایش ثبت شکایت',
            'show_minutes' => 'نمایش صورتجلسه‌ها',
            'show_education' => 'نمایش آموزش‌ها',
            'show_announcements' => 'نمایش اطلاعیه‌ها و بخشنامه‌ها',
            'show_congratulation_messages' => 'نمایش پیام‌های تبریک و تسلیت',
            'show_gallery' => 'نمایش گالری تصاویر',
            'show_videos' => 'نمایش ویدیوها',
            'show_contact' => 'نمایش اطلاعات تماس',
            'show_social_links' => 'نمایش شبکه‌های اجتماعی',
        ];
    }

    public function isSectionEnabled(string $key, bool $default = true): bool
    {
        $settings = $this->settings ?? [];

        // `show_news` is the current source of truth. Older rows can contain
        // only `show_news_slider`; use it strictly as a fallback when the new
        // key is absent. When the new key exists, the legacy key must never
        // override an explicit false value.
        if ($key === 'show_news') {
            if (array_key_exists('show_news', $settings)) {
                return (bool) $settings['show_news'];
            }

            if (array_key_exists('show_news_slider', $settings)) {
                return (bool) $settings['show_news_slider'];
            }

            return $default;
        }

        // The current frontend still asks for the legacy key as the second
        // side of an OR expression. Neutralize that legacy side whenever the
        // current key exists so it cannot re-enable a deliberately hidden
        // news section.
        if ($key === 'show_news_slider' && array_key_exists('show_news', $settings)) {
            return false;
        }

        return array_key_exists($key, $settings) ? (bool) $settings[$key] : $default;
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function unionType(): BelongsTo
    {
        return $this->belongsTo(UnionType::class, 'union_type_id');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'union_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(UnionMember::class, 'union_id');
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class, 'union_id');
    }

    /**
     * Direct latest published news relation.
     *
     * The public property with the same name is resolved by the accessor below
     * so homepage/union AJAX previews can also respect manual/disabled modes
     * without duplicating that decision logic across controllers and views.
     */
    public function latestPublishedNews(): HasOne
    {
        return $this->hasOne(Post::class, 'union_id')
            ->editorial()
            ->published()
            ->latestOfMany('published_at');
    }

    public function selectedPosts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class, 'union_selected_posts', 'union_id', 'post_id')
            ->withPivot('sort_order')
            ->withTimestamps()
            ->orderBy('union_selected_posts.sort_order')
            ->orderByDesc('posts.published_at');
    }

    /**
     * Published editorial posts explicitly selected by an administrator.
     *
     * This is intentionally separate from selectedPosts() so the admin/page
     * relation keeps its existing behavior while homepage previews only use
     * valid, currently publishable news.
     */
    public function selectedPublishedPosts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class, 'union_selected_posts', 'union_id', 'post_id')
            ->withPivot('sort_order')
            ->withTimestamps()
            ->published()
            ->editorial()
            ->orderBy('union_selected_posts.sort_order')
            ->orderByDesc('posts.published_at');
    }

    /**
     * Resolve the single news item used by homepage and AJAX union previews.
     *
     * auto     => latest published editorial post directly connected to union
     * manual   => first valid manually selected post (pivot sort_order)
     * disabled => no news; frontend falls back to union introduction
     *
     * A strict false news_enabled value also disables the preview. Null is kept
     * backward-compatible with legacy rows and behaves like enabled.
     */
    public function getLatestPublishedNewsAttribute(mixed $value = null): ?Post
    {
        $mode = $this->news_mode ?: 'auto';

        if ($this->news_enabled === false || $mode === 'disabled') {
            return null;
        }

        if ($mode === 'manual') {
            if (! $this->relationLoaded('selectedPublishedPosts')) {
                $this->setRelation(
                    'selectedPublishedPosts',
                    $this->selectedPublishedPosts()
                        ->with('featuredMedia')
                        ->get()
                );
            }

            // A historical manual selection may refer to another union.
            // Never surface that item in union previews or the homepage.
            return $this->getRelation('selectedPublishedPosts')
                ->first(fn (Post $post) => (int) $post->union_id === (int) $this->id);
        }

        if ($this->relationLoaded('latestPublishedNews')) {
            return $this->getRelation('latestPublishedNews');
        }

        $latestNews = $this->latestPublishedNews()
            ->with('featuredMedia')
            ->first();

        $this->setRelation('latestPublishedNews', $latestNews);

        return $latestNews;
    }

    public function announcements(): HasMany
    {
        return $this->hasMany(Announcement::class, 'union_id');
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class, 'union_id');
    }

    public function smsLogs(): HasMany
    {
        return $this->hasMany(SmsLog::class, 'union_id');
    }

    public function galleries(): HasMany
    {
        return $this->hasMany(Gallery::class, 'union_id');
    }

    public function videos(): HasMany
    {
        return $this->hasMany(Video::class, 'union_id');
    }

    public function congratulationMessages(): HasMany
    {
        return $this->hasMany(CongratulationMessage::class, 'union_id');
    }

    public function commissions(): HasMany
    {
        return $this->hasMany(UnionCommission::class, 'union_id')->orderBy('sort_order')->orderBy('id');
    }

    public function rules(): HasMany
    {
        return $this->hasMany(UnionRule::class, 'union_id')->orderBy('sort_order')->orderBy('id');
    }

    public function minutes(): HasMany
    {
        return $this->hasMany(UnionMinute::class, 'union_id')->orderByDesc('meeting_date')->orderBy('sort_order');
    }

    public function educations(): HasMany
    {
        return $this->hasMany(UnionEducation::class, 'union_id')->orderBy('sort_order')->orderBy('id');
    }

    public function prices(): HasMany
    {
        return $this->hasMany(UnionPrice::class, 'union_id')->orderBy('sort_order')->orderBy('id');
    }

    public function activeCommissions(): HasMany
    {
        return $this->commissions()->active();
    }

    public function getLogoUrlAttribute(): string
    {
        return PublicFileUrl::make($this->logo);
    }

    public function getCoverImageUrlAttribute(): string
    {
        return PublicFileUrl::make($this->cover_image);
    }

    public function getPrimaryImageAttribute(): ?string
    {
        return $this->cover_image ?: $this->logo ?: null;
    }

    public function getPrimaryImageUrlAttribute(): string
    {
        return PublicFileUrl::make($this->primary_image);
    }

    public function getManagerImageUrlAttribute(): string
    {
        return PublicFileUrl::make($this->manager_image);
    }

    public function getPriceListImageUrlAttribute(): string
    {
        return PublicFileUrl::make($this->price_list_image);
    }

    public function getSocialLinkItemsAttribute(): array
    {
        $labels = self::socialLinkLabels();

        return collect($this->social_links ?? [])
            ->only(array_keys($labels))
            ->map(fn ($url, $key) => [
                'key' => (string) $key,
                'label' => $labels[$key],
                'url' => self::safeActionUrl(is_string($url) ? $url : null),
            ])
            ->filter(fn ($item) => filled($item['url']))
            ->values()
            ->all();
    }

    public static function typeLabels(): array
    {
        return [
            self::TYPE_PRODUCTION => 'اتحادیه‌های تولیدی',
            self::TYPE_DISTRIBUTION => 'اتحادیه‌های توزیعی',
            self::TYPE_SERVICE => 'اتحادیه‌های خدماتی',
            self::TYPE_SPECIALIZED => 'اتحادیه‌های تخصصی',
        ];
    }

    public static function newsModeLabels(): array
    {
        return [
            'auto' => 'خودکار بر اساس اخبار متصل به اتحادیه',
            'manual' => 'انتخاب دستی خبرها',
            'disabled' => 'غیرفعال',
        ];
    }

    public function getActivePresidentButtonsAttribute(): array
    {
        return collect($this->president_buttons ?? [])
            ->map(function ($button) {
                $url = self::safeActionUrl($button['url'] ?? null);

                return [
                    'title' => trim((string) ($button['title'] ?? '')),
                    'url' => $url,
                    'icon' => UnionIcon::normalize($button['icon'] ?? null),
                    'target' => ($button['target'] ?? '_self') === '_blank' ? '_blank' : '_self',
                    'is_active' => ! empty($button['is_active']),
                ];
            })
            ->filter(fn ($button) => $button['is_active'] && filled($button['title']) && filled($button['url']))
            ->values()
            ->all();
    }

    public function getUnionTypeLabelAttribute(): string
    {
        return $this->unionType?->title ?: (self::typeLabels()[$this->union_type] ?? 'نامشخص');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function getDisplayTitleAttribute(): string
    {
        return $this->title ?: $this->name;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function resolveRouteBinding($value, $field = null)
    {
        $match = parent::resolveRouteBinding($value, $field);
        if ($match || $field !== null || ! request()->is('admin/unions/*') || ! ctype_digit((string) $value)) {
            return $match;
        }
        return $this->newQuery()->find($value);
    }
}
