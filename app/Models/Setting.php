<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Key/value settings. Every value is encrypted, since most of them are secrets. */
class Setting extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = 'name';

    protected $keyType = 'string';

    protected $fillable = ['name', 'value'];

    protected function casts(): array
    {
        return ['value' => 'encrypted'];
    }

    public static function get(string $name, ?string $default = null): ?string
    {
        return static::find($name)?->value ?? $default;
    }

    public static function put(string $name, ?string $value): void
    {
        static::updateOrCreate(['name' => $name], ['value' => $value]);
    }
}
