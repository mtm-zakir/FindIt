<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class SystemSetting extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'key',
        'value',
    ];

    public static function getValue(string $key, ?string $default = null): ?string
    {
        try {
            if (! Schema::hasTable('system_settings')) {
                return $default;
            }

            /** @var array<string, string|null> $all */
            $all = Cache::remember('system_settings.all', 300, function (): array {
                return self::query()->pluck('value', 'key')->all();
            });

            $val = $all[$key] ?? null;

            return ($val !== null && $val !== '') ? $val : $default;
        } catch (\Throwable) {
            return $default;
        }
    }

    public static function setValue(string $key, ?string $value): void
    {
        self::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value],
        );

        Cache::forget('system_settings.all');
    }
}
