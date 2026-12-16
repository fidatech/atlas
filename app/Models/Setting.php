<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $guarded = [];

    public static function get(string $key, mixed $default = null): mixed
    {
        static $cache = [];
        $scope = (tenant('id') ?? 'central').':'.$key;
        if (! array_key_exists($scope, $cache) || app()->runningUnitTests()) {
            $cache[$scope] = static::query()->where('key', $key)->value('value');
        }

        return $cache[$scope] ?? $default;
    }

    public static function put(string $key, mixed $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }
}
