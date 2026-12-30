<?php

namespace App\Services;

use App\Models\Menu;
use App\Support\Features;
use Illuminate\Support\Collection;

class MenuService
{
    /**
     * @return Collection<int, \App\Models\MenuItem>
     */
    public function items(string $location = 'main'): Collection
    {
        $attributes = request()->attributes;
        $menus = $attributes->get(self::class, []);

        if (! isset($menus[$location])) {
            // Header and footer are always rendered together. The home page
            // requests its quick menu first, so include it in the same batch.
            $locations = $menus === [] ? array_unique(['top', 'main', 'footer', $location]) : [$location];
            $latestIds = Menu::query()
                ->whereIn('location', $locations)
                ->where('is_active', true)
                ->groupBy('location')
                ->selectRaw('MAX(id)');
            $active = Menu::query()
                ->whereIn('id', $latestIds)
                ->with(['rootItems' => fn ($query) => $query->where('is_active', true)])
                ->get()
                ->keyBy('location');

            foreach ($locations as $key) {
                $menus[$key] = Features::filterMenuItems($active->get($key)?->rootItems ?? collect());
            }

            // Never share menu trees or feature flags across requests.
            $attributes->set(self::class, $menus);
        }

        return $menus[$location];
    }
}
