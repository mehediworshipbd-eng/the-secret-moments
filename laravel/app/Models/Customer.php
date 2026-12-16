<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class Customer extends Authenticatable
{
    protected $guarded = ['id'];
    protected $hidden = ['password', 'remember_token'];
    protected $casts = ['phone_verified_at' => 'datetime', 'last_order_at' => 'datetime', 'is_blocked' => 'boolean', 'total_spent' => 'decimal:2'];

    public function orders() { return $this->hasMany(Order::class)->latest('id'); }
    public function addresses() { return $this->hasMany(CustomerAddress::class); }
}
