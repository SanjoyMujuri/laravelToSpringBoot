<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WbIfmsSmsService
{
    /**
     * Send an OTP SMS via the WB IFMS notification API.
     *
     * Endpoint and templateId are read from config/services.php (wb_ifms_sms).
     * Override per-request via the $extra array when needed.
     *
     * Config keys:
     *   services.wb_ifms_sms.endpoint    → WB_IFMS_SMS_ENDPOINT   (.env)
     *   services.wb_ifms_sms.template_id → WB_IFMS_SMS_TEMPLATE_ID (.env)
     *
     * @param  string  $phoneNumber  10-digit mobile number of the recipient
     * @param  string  $otp          OTP to include in the message
     * @param  array   $extra        Optional payload overrides (userId, name, password, etc.)
     * @return array{success: bool, status: int|null, body: mixed, message: string}
     */
    public function sendOtp(string $phoneNumber, string $otp, array $extra = []): array
    {
        $payload = array_merge([
            'phoneNumber' => $phoneNumber,
            'templateId'  => config('services.wb_ifms_sms.template_id_loginOtp'),
            'userId'      => '',
            'name'        => '',
            'password'    => '',
            'otp'         => $otp,
            'schemeCode'  => '',
            'amount'      => '',
            'slsCode'     => '',
            'fto'         => '',
            'ddoUser'     => '',
            'value'       => '',
            'date'        => '',
            'reason'      => '',
        ], $extra);

        $endpoint = config('services.wb_ifms_sms.endpoint');

        try {
            $response = Http::withHeaders(['Content-Type' => 'application/json'])
                ->timeout(15)
                ->post($endpoint, $payload);

            $success = $response->successful();

            if (!$success) {
                Log::warning('WbIfmsSmsService: Non-2xx response', [
                    'phone'  => $phoneNumber,
                    'status' => $response->status(),
                    'body'   => $response->body(),
                ]);
            }

            return [
                'success' => $success,
                'status'  => $response->status(),
                'body'    => $response->json() ?? $response->body(),
                'message' => $success ? 'SMS sent successfully.' : 'SMS gateway returned an error.',
            ];
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            Log::error('WbIfmsSmsService: Connection failed', [
                'phone' => $phoneNumber,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'status'  => null,
                'body'    => null,
                'message' => 'Could not reach the SMS gateway: ' . $e->getMessage(),
            ];
        }
    }
}
