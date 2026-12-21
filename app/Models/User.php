<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

use Laravel\Sanctum\HasApiTokens;


class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, Notifiable;

    protected $fillable = [
        'name',
        'username',
        // 'email',
        'password',
        'initial_password',
    ];

    protected $hidden = [
        'password',
        'remember_token'
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'initial_password' => 'encrypted',
        ];
    }

    public function sendEmailVerificationNotification() {
        $this->notify(new \App\Notifications\VerifyEmailNotification());
        // $this->notify(new CustomVerifyEmail);
    }

    public function sendPasswordResetNotification($token) {
        $this->notify(new \App\Notifications\ResetPasswordNotification($token));
    }

    public function pengajuanPendaftaran(): HasOne {
        return $this->hasOne(PengajuanPendaftaran::class, 'user_id');
    }

    public function berkasPendaftaran(): HasMany {
        return $this->hasMany(BerkasPendaftaran::class, 'user_id');
    }
}
