<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Courier extends Model
{
    protected $table = 'couriers';
    protected $guarded = ['id'];
    protected $casts = ['options' => 'array', 'is_active' => 'boolean', 'is_default' => 'boolean'];
    public function getCredentialsArrayAttribute(): array
    {
        if (! $this->credentials) return [];
        try { return json_decode(\Illuminate\Support\Facades\Crypt::decryptString($this->credentials), true) ?: []; } catch (\Throwable) { return []; }
    }
    public function setCredentialsArray(array $data): void
    {
        $this->credentials = \Illuminate\Support\Facades\Crypt::encryptString(json_encode($data));
    }
}
