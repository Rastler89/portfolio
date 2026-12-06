<?php

namespace App\Models;

use App\Models\Concerns\HasUuidColumn;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Diseño o modelo 3D (propio o de terceros) que se puede imprimir en varios pedidos.
 */
class PrintProject extends Model
{
    use HasUuidColumn;
    use SoftDeletes;

    public const STATUSES = ['idea' => 'Idea', 'designing' => 'Diseñando', 'testing' => 'Probando', 'ready' => 'Listo', 'archived' => 'Archivado'];

    protected $fillable = [
        'code', 'name', 'description', 'client_id', 'status', 'source_url', 'license',
        'default_material_id', 'estimated_grams', 'estimated_print_minutes', 'image_media_id', 'notes',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function defaultMaterial(): BelongsTo
    {
        return $this->belongsTo(Material::class, 'default_material_id');
    }

    public function image(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'image_media_id');
    }

    public static function nextCode(): string
    {
        $last = static::withTrashed()->where('code', 'like', '3D-%')->orderByDesc('id')->value('code');
        $n = $last ? ((int) substr($last, 3)) + 1 : 1;

        return sprintf('3D-%04d', $n);
    }
}
