<?php

namespace App\Services;

use App\Models\SmsLog;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Sends SMS with the provider chosen in Settings > SMS. With no provider/API key
 * the message is only written to the log + sms_logs (status "logged"), so the shop
 * keeps working until the SMS account is ready.
 */
class SmsService
{
    public function configured(): bool
    {
        return (bool) setting('sms_provider') && (bool) setting('sms_api_key');
    }

    public function send(string $phone, string $message, string $purpose = 'general', ?int $orderId = null): bool
    {
        $provider = setting('sms_provider');
        $status = 'logged';
        $response = null;

        if ($this->configured()) {
            try {
                $res = match ($provider) {
                    'bulksmsbd' => Http::timeout(10)->asForm()->post('https://bulksmsbd.net/api/smsapi', [
                        'api_key' => setting('sms_api_key'), 'senderid' => setting('sms_sender_id'),
                        'number' => '88'.$phone, 'message' => $message,
                    ]),
                    'smsnetbd' => Http::timeout(10)->asForm()->post('https://api.sms.net.bd/sendsms', [
                        'api_key' => setting('sms_api_key'), 'msg' => $message, 'to' => '88'.$phone,
                        'sender_id' => setting('sms_sender_id'),
                    ]),
                    'sslwireless' => Http::timeout(10)->post('https://smsplus.sslwireless.com/api/v3/send-sms', [
                        'api_token' => setting('sms_api_key'), 'sid' => setting('sms_sender_id'),
                        'msisdn' => '88'.$phone, 'sms' => $message, 'csms_id' => uniqid(),
                    ]),
                    default => null,
                };
                $response = $res?->body();
                $status = $res && $res->successful() ? 'sent' : 'failed';
            } catch (\Throwable $e) {
                $status = 'failed';
                $response = $e->getMessage();
            }
        } else {
            Log::info("[SMS not configured] to {$phone}: {$message}");
        }

        SmsLog::create([
            'phone' => $phone, 'purpose' => $purpose, 'message' => mb_substr($message, 0, 640),
            'provider' => $provider ?: 'log', 'status' => $status, 'response' => $response, 'order_id' => $orderId,
        ]);

        return $status !== 'failed';
    }
}
