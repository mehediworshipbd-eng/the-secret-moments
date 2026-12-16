<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    protected $table = 'reviews';
    protected $guarded = ['id'];
    protected $casts = ['images' => 'array'];
    public function product() { return $this->belongsTo(Product::class); }
}
