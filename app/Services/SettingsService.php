<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

class SettingsService
{
    private const CACHE_KEY = 'cms.settings';

    /** @return array<string, ?string> */
    public function all(): array
    {
        return Cache::remember(self::CACHE_KEY, 3600, fn () => Setting::pluck('value', 'name')->all());
    }

    /** A saved value, else the default from config/cms.php. */
    public function get(string $name, ?string $default = null): ?string
    {
        $value = $this->all()[$name] ?? null;

        if ($value !== null && $value !== '') {
            return $value;
        }

        return $default ?? $this->definitions()[$name]['default'] ?? null;
    }

    public function setMany(array $values): void
    {
        foreach ($values as $name => $value) {
            Setting::updateOrCreate(['name' => $name], ['value' => $value]);
        }

        Cache::forget(self::CACHE_KEY);
    }

    /** @return array<string, array> flat list of definitions keyed by name */
    public function definitions(): array
    {
        return array_merge(...array_values(config('cms.settings')));
    }
}
