<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

/**
 * Rellena la columna uuid (ULID) que identifica el registro hacia fuera
 * (API de gestoría), separada del id interno.
 */
trait HasUuidColumn
{
    public static function bootHasUuidColumn(): void
    {
        static::creating(function ($model) {
            $model->uuid ??= (string) Str::ulid();
        });
    }
}
