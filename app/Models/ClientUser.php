<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\URL;

/**
 * Persona de un cliente con acceso al portal (/clientes). Se autentica con
 * el guard «client», separado del panel: nunca puede entrar en /panel.
 */
class ClientUser extends Authenticatable
{
    use Notifiable;

    protected $fillable = ['client_id', 'name', 'email', 'password', 'is_active', 'invited_at', 'last_login_at'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'invited_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * Enlace firmado para elegir contraseña (invitación o «he olvidado mi
     * contraseña»). Deja de valer en cuanto cambia la contraseña, porque la
     * firma incluye una huella de la contraseña actual.
     */
    public function passwordLink(int $hours = 72): string
    {
        return URL::temporarySignedRoute('portal.password.edit', now()->addHours($hours), [
            'clientUser' => $this->id,
            'v' => $this->passwordFingerprint(),
        ]);
    }

    public function passwordFingerprint(): string
    {
        return substr(hash_hmac('sha256', $this->email.'|'.($this->password ?? 'none'), (string) config('app.key')), 0, 16);
    }
}
