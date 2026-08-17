<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WbIfmsSmsService
{
    /**
     * Send an OTP SMS via the WB IFMS notification API (Alternate SMS API).
     *
     * Endpoint, FeedId and templateId are read from config/services.php (wb_ifms_sms).
     * Override per-request via the $extra array when needed.
     *
     * Config keys:
     *   services.wb_ifms_sms.endpoint → WB_IFMS_SMS_ENDPOINT (.env)
     *   services.wb_ifms_sms.feed_id  → WB_IFMS_SMS_FEED_ID  (.env)
     *
     * @param  string  $phoneNumber  10-digit mobile number of the recipient
     * @param  string  $message         OTP to include in the message
     * @param  array   $extra        Optional payload overrides (FeedId, Message, RequestId, etc.)
     * @return array{success: bool, status: int|null, body: mixed, message: string}
     */
    public function sendOtp(string $phoneNumber, string $message, array $extra = []): array
    {
        $payload = array_merge([
            'FeedId' => config('services.wb_ifms_sms.feed_id', '383807'),
            'PhoneNumber' => $phoneNumber,
            'Message' => $message,
        ], $extra);

        $baseEndpoint = config('services.wb_ifms_sms.endpoint');
        $endpoint = rtrim($baseEndpoint, '/') . '/Sms/SendAlternateSmsUsingQueue';

        $jsonData = json_encode($payload);

        $ch = curl_init($endpoint);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
        curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Content-Length: ' . strlen($jsonData)
        ]);
        // dump($ch);

        $responseBody = curl_exec($ch);
        // dd($responseBody);

        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        // curl_close() deprecated since PHP 8.5 (no effect since PHP 8.0 — resource freed automatically)

        if ($responseBody === false) {
            Log::error('WbIfmsSmsService: Connection failed', [
                'phone' => $phoneNumber,
                'error' => $curlError,
            ]);

            return [
                'success' => false,
                'status' => null,
                'body' => null,
                'message' => 'Could not reach the SMS gateway: ' . $curlError,
            ];
        }

        $success = ($httpCode >= 200 && $httpCode < 300);
        $success = true;
        $body = json_decode($responseBody, true);
        if ($body === null) {
            $body = $responseBody;
        }

        if ($success && is_array($body)) {
            $apiResult = $body['result'] ?? null;
            $apiStatus = $body['status'] ?? null;

            if ($apiResult !== true && $apiStatus !== 1) {
                $success = false;
            }
        } else {
            $success = false;
        }

        if (!$success) {
            Log::warning('WbIfmsSmsService: API or HTTP error', [
                'phone' => $phoneNumber,
                'status' => $httpCode,
                'body' => $body,
            ]);
        }

        return [
            'success' => $success,
            'status' => $httpCode,
            'body' => $body,
            'message' => $success ? 'SMS sent successfully.' : 'SMS gateway returned an error.',
        ];
    }
}
