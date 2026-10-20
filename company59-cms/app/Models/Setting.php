<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    use HasFactory;

    protected $table = 'setting';
    protected $primaryKey = 'setting_id';
    protected $fillable = ['group', 'key', 'value', 'serialized'];

    public static function getByKey($key, $default = null)
    {
        return Cache::remember("setting_{$key}", 3600, function () use ($key, $default) {
            $setting = static::where('key', $key)->first();
            if (!$setting) return $default;
            return $setting->serialized ? json_decode($setting->value, true) : $setting->value;
        });
    }

    public static function setKey($key, $value, $group = 'config')
    {
        $serialized = is_array($value) || is_object($value);
        $valStr = $serialized ? json_encode($value) : (string)$value;
        
        // Invalidate cache immediately
        Cache::forget("setting_{$key}");

        return static::updateOrCreate(
            ['key' => $key],
            ['group' => $group, 'value' => $valStr, 'serialized' => $serialized ? 1 : 0]
        );
    }

    public static function flushSettingsCache(): void
    {
        $keys = static::pluck('key');
        foreach ($keys as $k) {
            Cache::forget("setting_{$k}");
        }
    }
}
