<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class MatchItem extends Model
{
    public const CACHE_KEY = 'match_items_all';
    public const MIN_ITEMS = 3;
    public const MAX_ITEMS = 6;
    public const DEFAULT_LOGO_PATHS = [
        'images/brands/doxinate-24.png',
        'images/brands/elferri-xt.png',
        'images/brands/lactoflow.png',
        'images/brands/femarelle.png',
        'images/brands/clofert-max.png',
        'images/brands/zynometol-m.png',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'product_name',
        'logo_path',
        'usp_text',
        'is_active',
        'sort_order',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Return all match items cached as plain arrays.
     *
     * @return list<array{id: int, product: string, logo_path: string, usp: string, is_active: bool, sort_order: int}>
     */
    public static function getAllCached(): array
    {
        try {
            return Cache::rememberForever(self::CACHE_KEY, function () {
                if (! Schema::hasTable('match_items')) {
                    return self::fallbackItems();
                }

                $records = self::query()
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->get();

                if ($records->isEmpty()) {
                    return self::fallbackItems();
                }

                return $records->map(static function (self $item): array {
                    return [
                        'id' => (int) $item->id,
                        'product' => (string) $item->product_name,
                        'logo_path' => (string) $item->logo_path,
                        'usp' => (string) $item->usp_text,
                        'is_active' => (bool) $item->is_active,
                        'sort_order' => (int) $item->sort_order,
                    ];
                })->values()->all();
            });
        } catch (\Throwable) {
            return self::fallbackItems();
        }
    }

    /**
     * Return active (visible) match pairs formatted with full logo URLs for the frontend game.
     *
     * @return list<array{id: int, product: string, logoUrl: string, usp: string}>
     */
    public static function getActiveForGame(): array
    {
        $active = array_values(array_filter(
            self::getAllCached(),
            static fn (array $item): bool => (bool) ($item['is_active'] ?? true)
        ));

        if (count($active) < self::MIN_ITEMS) {
            $active = self::fallbackItems();
        }

        return array_map(static function (array $item): array {
            return [
                'id' => (int) $item['id'],
                'product' => (string) $item['product'],
                'logoUrl' => asset($item['logo_path']),
                'usp' => (string) $item['usp'],
            ];
        }, array_slice($active, 0, self::MAX_ITEMS));
    }

    /**
     * Check whether a logo path belongs to the bundled default starter assets.
     */
    public static function isDefaultAssetPath(?string $path): bool
    {
        return $path !== null && in_array($path, self::DEFAULT_LOGO_PATHS, true);
    }

    /**
     * Clear the cached match items.
     */
    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Default starter pairs fallback.
     *
     * @return list<array{id: int, product: string, logo_path: string, usp: string, is_active: bool, sort_order: int}>
     */
    private static function fallbackItems(): array
    {
        return [
            [
                'id' => 1,
                'product' => 'Doxinate 24',
                'logo_path' => 'images/brands/doxinate-24.png',
                'usp' => 'Instant release & action in NVP',
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'id' => 2,
                'product' => 'Elferri XT',
                'logo_path' => 'images/brands/elferri-xt.png',
                'usp' => 'Armed with liposomal technology – lesser side effects & better absorption',
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'id' => 3,
                'product' => 'Lactoflow',
                'logo_path' => 'images/brands/lactoflow.png',
                'usp' => 'Instant milk sufficiency',
                'is_active' => true,
                'sort_order' => 3,
            ],
            [
                'id' => 4,
                'product' => 'Femarelle',
                'logo_path' => 'images/brands/femarelle.png',
                'usp' => 'The only PhytoSERM brand with patented DT56a',
                'is_active' => true,
                'sort_order' => 4,
            ],
            [
                'id' => 5,
                'product' => 'Clofert Max',
                'logo_path' => 'images/brands/clofert-max.png',
                'usp' => 'Combipack maximizing male fertility',
                'is_active' => true,
                'sort_order' => 5,
            ],
            [
                'id' => 6,
                'product' => 'Zynometol M',
                'logo_path' => 'images/brands/zynometol-m.png',
                'usp' => 'A Powerful Pair for Utmost Care in PMOS',
                'is_active' => true,
                'sort_order' => 6,
            ],
        ];
    }
}
