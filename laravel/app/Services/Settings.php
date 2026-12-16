<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

/** Key/value settings from the `settings` table, cached; secrets encrypted with APP_KEY. */
class Settings
{
    private ?array $all = null;

    public function all(): array
    {
        return $this->all ??= Cache::rememberForever('settings.all', function () {
            $out = [];
            foreach (Setting::all() as $s) {
                $v = $s->value;
                if ($s->is_encrypted && $v !== null && $v !== '') {
                    try { $v = Crypt::decryptString($v); } catch (\Throwable) { $v = ''; }
                }
                $out[$s->key] = $v;
            }
            return $out;
        });
    }

    public function get(string $key, $default = null)
    {
        $v = $this->all()[$key] ?? null;
        return ($v === null || $v === '') ? $default : $v;
    }

    public function bool(string $key, bool $default = false): bool
    {
        $v = $this->get($key);
        return $v === null ? $default : in_array((string) $v, ['1', 'true', 'on', 'yes'], true);
    }

    public function set(string $key, $value, string $group = 'general', bool $secret = false): void
    {
        $row = Setting::firstOrNew(['key' => $key]);
        if (! $row->exists) { $row->group = $group; $row->type = $secret ? 'secret' : 'string'; $row->is_encrypted = $secret; }
        $value = is_bool($value) ? ($value ? '1' : '0') : $value;
        $row->value = ($row->is_encrypted && $value !== null && $value !== '') ? Crypt::encryptString((string) $value) : $value;
        $row->save();
        $this->flush();
    }

    public function flush(): void
    {
        $this->all = null;
        Cache::forget('settings.all');
    }
}
