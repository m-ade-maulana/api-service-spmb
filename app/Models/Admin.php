<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Admin extends Authenticatable
{
    use Notifiable;

    protected $table = 'admins';

    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'level',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function aktivitasLogs(): HasMany
    {
        return $this->hasMany(AdminActivityLog::class, 'admin_id');
    }

    public function riwayatStatusPendaftaran(): HasMany
    {
        return $this->hasMany(RiwayatStatusPendaftaran::class, 'admin_id');
    }

    public function administrasiTerverifikasi(): HasMany
    {
        return $this->hasMany(
            AdministrasiPendaftaran::class,
            'verified_by'
        );
    }
}
