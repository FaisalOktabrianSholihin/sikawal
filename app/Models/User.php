<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'username', 'nip', 'regu'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $attributes = ['aktif' => true, 'harus_ganti_password' => false];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'aktif' => 'boolean',
            'harus_ganti_password' => 'boolean',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /** true bila punya salah satu izin. Dipakai menu sidebar ('can'), Blade, dan middleware 'izin:...'. */
    public function bisa(string|array $izin): bool
    {
        return array_intersect((array) $izin, $this->role?->daftarIzin() ?? []) !== [];
    }

    /** Nama rute halaman pertama yang boleh dibuka pengguna ini. */
    public function beranda(): string
    {
        foreach (config('sikawal.beranda') as $izin => $rute) {
            if ($this->bisa($izin)) {
                return $rute;
            }
        }

        return 'akun.index';
    }

    /**
     * Mencegah orang menaikkan aksesnya sendiri: selain super admin, hanya boleh memberi atau
     * mengubah role yang izinnya tidak melebihi izin miliknya.
     */
    public function bolehMemberi(Role $role): bool
    {
        return $this->role->super || (! $role->super && $this->bolehMemberiIzin($role->daftarIzin()));
    }

    public function bolehMemberiIzin(array $izin): bool
    {
        return $this->role->super || array_diff($izin, $this->role->daftarIzin(), config('sikawal.izin_bukan_super')) === [];
    }
}
