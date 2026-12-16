<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Admin extends Authenticatable
{
    use SoftDeletes;

    protected $guarded = ['id'];
    protected $hidden = ['password', 'remember_token', 'two_factor_secret'];
    protected $casts = ['last_login_at' => 'datetime', 'is_active' => 'boolean', 'password' => 'hashed'];

    public function role() { return $this->belongsTo(Role::class); }

    public function isSuperAdmin(): bool
    {
        return (bool) $this->role?->is_system;
    }

    public function hasPermission(string $perm): bool
    {
        if ($this->isSuperAdmin()) return true;
        static $cache = [];
        $key = $this->role_id;
        $cache[$key] ??= $this->role?->permissions()->pluck('name')->all() ?? [];
        return in_array($perm, $cache[$key], true);
    }
}
