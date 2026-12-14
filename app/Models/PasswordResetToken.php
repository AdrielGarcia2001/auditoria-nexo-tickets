<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['email', 'token', 'created_at'])]
class PasswordResetToken extends Model
{
    public $timestamps = false;

    protected $table = 'password_reset_tokens';

    protected $primaryKey = 'email';

    public $incrementing = false;

    protected $casts = [
        'created_at' => 'datetime',
    ];

    /** El usuario asociado a este token de recuperación. */
    public function usuario()
    {
        return $this->belongsTo(User::class, 'email', 'email');
    }
}
