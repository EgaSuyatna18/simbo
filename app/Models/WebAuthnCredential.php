<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebAuthnCredential extends Model
{
    protected $table = 'webauthn_credentials';

    protected $fillable = [
        'credential_id',
        'public_key',
        'algorithm',
        'sign_count',
        'label',
        'last_used_at',
    ];

    protected function casts(): array
    {
        return [
            'algorithm' => 'integer',
            'sign_count' => 'integer',
            'last_used_at' => 'datetime',
        ];
    }
}
