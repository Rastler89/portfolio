<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SlugRedirect extends Model
{
    protected $fillable = ['model_type', 'old_slug', 'new_slug'];

    /**
     * Registra que $old pasa a ser $new: la URL antigua responderá 301.
     * Evita bucles y cadenas de redirecciones.
     */
    public static function redirect(string $type, string $old, string $new): void
    {
        static::where('model_type', $type)->where('old_slug', $new)->delete();
        static::where('model_type', $type)->where('new_slug', $old)->update(['new_slug' => $new]);
        static::updateOrCreate(['model_type' => $type, 'old_slug' => $old], ['new_slug' => $new]);
    }
}
