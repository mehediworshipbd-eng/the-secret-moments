<?php

namespace App\Services\Courier\Drivers;

use App\Models\Courier;
use App\Models\Order;
use App\Services\Courier\CourierException;

abstract class BaseDriver
{
    protected array $cred;

    public function __construct(protected Courier $courier)
    {
        $this->cred = $courier->credentials_array;
    }

    protected function need(array $keys): void
    {
        $missing = array_filter($keys, fn ($k) => empty($this->cred[$k]));
        if ($missing) {
            throw new CourierException("{$this->courier->name} API keys are not set yet. Add them in Settings > Couriers, or use Manual courier for now.");
        }
    }

    protected function live(): bool { return $this->courier->mode === 'live'; }

    /** Discreet item description for the parcel (no product names on adult items). */
    protected function itemNote(Order $order): string
    {
        return 'Personal care items ('.$order->items->sum('quantity').' pcs)';
    }

    protected function cod(Order $order): float { return (float) $order->due_amount; }

    public static function map(string $raw, array $map): string
    {
        $r = strtolower($raw);
        foreach ($map as $needle => $status) if (str_contains($r, $needle)) return $status;
        return 'in_transit';
    }
}
