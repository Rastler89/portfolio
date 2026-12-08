<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Mensaje de la conversación de una solicitud. Lo escribe Rastler (user_id)
 * o una persona del cliente (client_user_id).
 */
class ClientRequestComment extends Model
{
    protected $fillable = ['client_request_id', 'user_id', 'client_user_id', 'body'];

    public function request(): BelongsTo
    {
        return $this->belongsTo(ClientRequest::class, 'client_request_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function clientUser(): BelongsTo
    {
        return $this->belongsTo(ClientUser::class);
    }

    /** @return array<string, mixed> */
    public function toThread(): array
    {
        return [
            'id' => $this->id,
            'from_staff' => $this->user_id !== null,
            'author' => $this->user_id ? 'Rastler' : ($this->clientUser?->name ?? 'Cliente'),
            'body' => $this->body,
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
