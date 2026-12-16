<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    protected $table = 'roles';
    protected $guarded = ['id'];
    public function permissions() { return $this->belongsToMany(Permission::class, 'permission_role'); }
    public function admins() { return $this->hasMany(Admin::class); }
}
