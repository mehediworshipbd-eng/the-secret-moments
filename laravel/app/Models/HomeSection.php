<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HomeSection extends Model
{
    protected $table = 'home_sections';
    protected $guarded = ['id'];
    protected $casts = ['settings' => 'array', 'is_active' => 'boolean'];
}
