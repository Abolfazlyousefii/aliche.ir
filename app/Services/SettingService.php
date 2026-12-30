<?php

namespace App\Services;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Cache;

class SettingService
{
    private const CACHE_KEY = 'site_settings.all';

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->all()[$key] ?? $default;
    }

    public function group(string $group): array
    {
        return collect($this->all())->filter(fn ($value, $key) => str_starts_with($key, $group.'.'))->all();
    }

    public function set(string $key, mixed $value, ?string $group = null): void
    {
        SiteSetting::updateOrCreate(['key' => $key], ['group' => $group, 'value' => $value]);
        request()->attributes->remove(self::class);
        Cache::forget(self::CACHE_KEY);
    }

    public function setMany(array $values, string $group): void
    {
        foreach ($values as $key => $value) {
            $this->set($group.'.'.$key, $value, $group);
        }
    }

    public function all(): array
    {
        // The layout, header and footer resolve separate service instances.
        // Read the shared cache just once for this request, including empty settings.
        $attributes = request()->attributes;
        if ($attributes->has(self::class)) {
            return $attributes->get(self::class);
        }

        $settings = Cache::rememberForever(self::CACHE_KEY, fn () => SiteSetting::query()
            ->get(['key', 'value'])
            ->mapWithKeys(fn (SiteSetting $setting) => [$setting->key => $setting->value])
            ->all());
        $attributes->set(self::class, $settings);

        return $settings;
    }
}
