<?php

namespace App\Models;

use App\Support\PublicFileUrl;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class System extends Model
{
    use HasFactory;

    public const TARGETS = ['_self', '_blank'];
    public const ICON_PRESETS = [
        '💻' => 'رایانه',
        '🌐' => 'درگاه اینترنتی',
        '🧾' => 'مالیات و فاکتور',
        '📨' => 'پیام و شکایت',
        '🎓' => 'آموزش',
        '🔍' => 'استعلام',
        '✅' => 'تایید و مجوز',
        '📢' => 'اطلاع‌رسانی',
        '⚖️' => 'حقوقی و بازرسی',
        '🔐' => 'احراز هویت',
        '📊' => 'گزارش و آمار',
        '🏢' => 'اتحادیه‌ها',
    ];
    public const STATUSES = ['draft', 'pending', 'approved', 'rejected', 'published', 'archived'];

    protected $fillable = [
        'title',
        'slug',
        'description',
        'short_description',
        'icon',
        'image',
        'link',
        'category_id',
        'target',
        'status',
        'published_at',
        'created_by',
        'approved_by',
        'rejected_reason',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopePublished($query)
    {
        return $query
            ->where('status', 'published')
            ->where('is_active', true)
            ->where(fn ($query) => $query->whereNull('published_at')->orWhere('published_at', '<=', now()))
            ->tap(fn ($query) => \App\Support\Features::excludeComplaintRecords($query));
    }

    public static function statusLabels(): array
    {
        return [
            'draft' => 'پیش‌نویس',
            'pending' => 'در انتظار تایید',
            'approved' => 'تایید شده',
            'rejected' => 'رد شده',
            'published' => 'منتشر شده',
            'archived' => 'آرشیو شده',
        ];
    }

    public function getStatusLabelAttribute(): string
    {
        return self::statusLabels()[$this->status] ?? $this->status;
    }

    public function getImageUrlAttribute(): string
    {
        return PublicFileUrl::make($this->image);
    }

    public static function normalizePublicLink(?string $value): ?string
    {
        $link = trim((string) $value);

        if ($link === '' || $link === '#' || preg_match('/[\x00-\x20\x7f]/', $link) || str_contains($link, '\\')) {
            return null;
        }

        if (str_starts_with($link, '/') && ! str_starts_with($link, '//')) {
            return $link;
        }

        if (! filter_var($link, FILTER_VALIDATE_URL)) {
            return null;
        }

        $scheme = strtolower((string) parse_url($link, PHP_URL_SCHEME));
        $host = strtolower((string) parse_url($link, PHP_URL_HOST));

        if (! in_array($scheme, ['http', 'https'], true)
            || $host === ''
            || in_array($host, ['example.com', 'www.example.com'], true)) {
            return null;
        }

        return $link;
    }

    public function getPublicLinkAttribute(): ?string
    {
        $link = self::normalizePublicLink($this->link);

        if ($link === null) {
            return null;
        }

        return str_starts_with($link, '/') ? url($link) : $link;
    }

    public static function iconPresets(): array
    {
        return self::ICON_PRESETS;
    }

    public static function targetLabels(): array
    {
        return [
            '_self' => 'همان پنجره',
            '_blank' => 'پنجره جدید',
        ];
    }

    public function getTargetLabelAttribute(): string
    {
        return self::targetLabels()[$this->target] ?? $this->target;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
