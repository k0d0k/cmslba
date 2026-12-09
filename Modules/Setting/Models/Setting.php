<?php

namespace Modules\Setting\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['group', 'key', 'value'];

    /**
     * @param  string|null  $connection  Koneksi DB eksplisit (mis. 'tenant').
     *                                   Null = koneksi default (central).
     */
    public static function get(string $key, $default = null, string $group = 'general', ?string $connection = null)
    {
        $row = static::queryFor($connection)->where('group', $group)->where('key', $key)->first();

        return $row?->value ?? $default;
    }

    public static function put(string $key, $value, string $group = 'general', ?string $connection = null): void
    {
        static::queryFor($connection)->updateOrCreate(
            ['group' => $group, 'key' => $key],
            ['value' => is_array($value) ? json_encode($value) : $value],
        );
    }

    protected static function queryFor(?string $connection)
    {
        return $connection ? static::on($connection) : static::query();
    }
}
