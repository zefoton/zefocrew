<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppSetting extends Model
{
    public const TIMEZONES = [
        'Asia/Jakarta' => 'WIB (UTC+7) - Asia/Jakarta',
        'Asia/Makassar' => 'WITA (UTC+8) - Asia/Makassar',
        'Asia/Jayapura' => 'WIT (UTC+9) - Asia/Jayapura',
        'Asia/Singapore' => 'SGT (UTC+8) - Asia/Singapore',
        'UTC' => 'UTC (UTC+0)',
        'Asia/Tokyo' => 'JST (UTC+9) - Asia/Tokyo',
        'Europe/London' => 'GMT/BST - Europe/London',
        'America/New_York' => 'EST/EDT - America/New_York',
    ];

    protected $fillable = [
        'key',
        'value',
    ];

    protected $casts = [
        'value' => 'array',
    ];

    public static function getValue(string $key, mixed $default = null): mixed
    {
        return static::where('key', $key)->value('value') ?? $default;
    }

    public static function setValue(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }

    public static function getSystemTimezone(): string
    {
        $tz = static::getValue('app_timezone', 'Asia/Jakarta');
        if (is_string($tz) && array_key_exists($tz, self::TIMEZONES)) {
            return $tz;
        }

        return 'Asia/Jakarta';
    }
}
