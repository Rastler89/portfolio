<?php

namespace App\Models;

use App\Models\Concerns\HasUuidColumn;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Cliente compartido por Impresión 3D, Desarrollo web y Facturación. Puede
 * ser externo o una submarca propia de Rastler (type = brand).
 */
class Client extends Model
{
    use HasUuidColumn;
    use SoftDeletes;

    public const TYPES = ['individual' => 'Particular', 'company' => 'Empresa', 'brand' => 'Submarca propia'];

    protected $fillable = [
        'type', 'name', 'legal_name', 'tax_id', 'email', 'phone',
        'address_line', 'city', 'postal_code', 'province', 'country', 'notes',
    ];

    public function printOrders(): HasMany
    {
        return $this->hasMany(PrintOrder::class);
    }

    public function devProjects(): HasMany
    {
        return $this->hasMany(DevProject::class);
    }

    /** Personas con acceso al portal de clientes. */
    public function portalUsers(): HasMany
    {
        return $this->hasMany(ClientUser::class);
    }

    public function requests(): HasMany
    {
        return $this->hasMany(ClientRequest::class);
    }
}
