<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class SiteSetting extends Model
{
    public const CACHE_KEY = 'site_settings_current';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'project_title',
        'favicon_path',
    ];

    /**
     * Get the current site settings with caching.
     */
    public static function current(): self
    {
        try {
            return Cache::rememberForever(self::CACHE_KEY, function () {
                if (! Schema::hasTable('site_settings')) {
                    return new self([
                        'project_title' => config('app.name', 'Pharma Match Game'),
                        'favicon_path' => null,
                    ]);
                }

                return self::query()->first() ?? new self([
                    'project_title' => config('app.name', 'Pharma Match Game'),
                    'favicon_path' => null,
                ]);
            });
        } catch (\Throwable) {
            return new self([
                'project_title' => config('app.name', 'Pharma Match Game'),
                'favicon_path' => null,
            ]);
        }
    }

    /**
     * Clear the cached site settings.
     */
    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
