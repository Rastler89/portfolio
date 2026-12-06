<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    protected $fillable = ['key', 'value'];

    protected function casts(): array
    {
        return [
            'value' => 'array',
        ];
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return static::query()->where('key', $key)->value('value') ?? $default;
    }

    /**
     * @param  list<string>  $keys
     * @return array<string, mixed>
     */
    public static function many(array $keys): array
    {
        $values = static::query()->whereIn('key', $keys)->get()->pluck('value', 'key');

        return collect($keys)->mapWithKeys(fn (string $key) => [$key => $values[$key] ?? null])->all();
    }
}
