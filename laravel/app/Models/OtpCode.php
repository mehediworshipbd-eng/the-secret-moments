<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OtpCode extends Model
{
    protected $table = 'otp_codes';
    protected $guarded = ['id'];
    const UPDATED_AT = null;
    protected $casts = ['expires_at' => 'datetime', 'verified_at' => 'datetime'];
}
