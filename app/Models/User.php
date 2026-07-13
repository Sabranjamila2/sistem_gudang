<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_MANAGER = 'manajer';
    public const ROLE_STAFF = 'petugas';

    public const ROLES = [
        self::ROLE_ADMIN,
        self::ROLE_MANAGER,
        self::ROLE_STAFF,
    ];

    /**
     * Kolom yang boleh diisi (mass assignable).
     * Pastikan 'name', 'email', 'password' ada di sini.
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
    ];

    /**
     * Kolom yang harus disembunyikan.
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Kolom yang tipe datanya perlu di-casting.
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    public function allowedManagedRoles(): array
    {
        return $this->role === self::ROLE_ADMIN
            ? self::ROLES
            : [self::ROLE_STAFF];
    }

    public function canManageUser(self $target): bool
    {
        return $this->role === self::ROLE_ADMIN || $target->role === self::ROLE_STAFF;
    }

    public function purchaseRequests()
    {
        return $this->hasMany(PurchaseRequest::class, 'requested_by');
    }
}
