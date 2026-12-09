<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $guarded = [];

    public static function get(string $name, $default = null)
    {
        try {
            return static::where('name', $name)->value('value') ?? $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }

    public static function put(string $name, $value): void
    {
        static::updateOrCreate(['name' => $name], ['value' => $value]);
    }
}
