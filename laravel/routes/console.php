<?php

use App\Models\Admin;
use App\Models\OtpCode;
use App\Models\Shipment;
use App\Services\Courier\CourierManager;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// php artisan tsm:create-admin  -> first Super Admin on the live server (no default password in seeds)
Artisan::command('tsm:create-admin {email} {name=Owner}', function (string $email, string $name) {
    $password = $this->secret('Password (min 8 characters)');
    if (strlen((string) $password) < 8) { $this->error('Password too short.'); return 1; }
    Admin::updateOrCreate(['email' => $email], ['name' => $name, 'role_id' => 1, 'password' => $password, 'is_active' => 1]);
    $this->info("Super Admin {$email} is ready. Log in at /".config('shop.admin_path').'/login');
})->purpose('Create or reset a Super Admin login');

// Pull courier status for parcels not updated by webhook in the last 2 hours
Artisan::command('tsm:sync-shipments', function (CourierManager $couriers) {
    $n = 0;
    Shipment::with('courier', 'order')->where('is_active', 1)->whereIn('status', ['created', 'picked', 'in_transit'])
        ->whereHas('courier', fn ($q) => $q->where('code', '!=', 'manual')->whereNotNull('credentials'))
        ->where(fn ($q) => $q->whereNull('last_synced_at')->orWhere('last_synced_at', '<', now()->subHours(2)))
        ->limit(200)->get()->each(function ($s) use ($couriers, &$n) {
            try { $couriers->sync($s); $n++; } catch (\Throwable $e) { report($e); }
        });
    $this->info("Synced {$n} shipments.");
})->purpose('Update courier statuses');

// Hostinger cron: * * * * * cd /home/USER/domains/thesecretmoment.com && php artisan schedule:run >> /dev/null 2>&1
Schedule::command('tsm:sync-shipments')->everyThirtyMinutes()->withoutOverlapping();
Schedule::command('queue:work --stop-when-empty --max-time=50')->everyMinute()->withoutOverlapping();
Schedule::call(fn () => OtpCode::where('created_at', '<', now()->subDay())->delete())->daily();
