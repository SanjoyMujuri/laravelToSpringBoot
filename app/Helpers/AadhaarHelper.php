<?php

namespace App\Helpers;

class AadhaarHelper
{
    private static $d = [
        [0, 1, 2, 3, 4, 5, 6, 7, 8, 9],
        [1, 2, 3, 4, 0, 6, 7, 8, 9, 5],
        [2, 3, 4, 0, 1, 7, 8, 9, 5, 6],
        [3, 4, 0, 1, 2, 8, 9, 5, 6, 7],
        [4, 0, 1, 2, 3, 9, 5, 6, 7, 8],
        [5, 9, 8, 7, 6, 0, 4, 3, 2, 1],
        [6, 5, 9, 8, 7, 1, 0, 4, 3, 2],
        [7, 6, 5, 9, 8, 2, 1, 0, 4, 3],
        [8, 7, 6, 5, 9, 3, 2, 1, 0, 4],
        [9, 8, 7, 6, 5, 4, 3, 2, 1, 0]
    ];

    private static $p = [
        [0, 1, 2, 3, 4, 5, 6, 7, 8, 9],
        [1, 5, 7, 6, 2, 8, 3, 0, 9, 4],
        [5, 8, 0, 3, 7, 9, 6, 1, 4, 2],
        [8, 9, 1, 6, 0, 4, 3, 5, 2, 7],
        [9, 4, 5, 3, 1, 2, 6, 8, 7, 0],
        [4, 2, 8, 6, 5, 7, 3, 9, 0, 1],
        [2, 7, 9, 3, 8, 0, 6, 4, 1, 5],
        [7, 0, 4, 6, 9, 1, 3, 2, 5, 8]
    ];

    private static $inv = [0, 4, 3, 2, 1, 5, 6, 7, 8, 9];

    public static function validate($aadhaar)
    {
        if (!ctype_digit($aadhaar) || strlen($aadhaar) !== 12) {
            return false; // must be 12 digits
        }

        $array = array_reverse(str_split($aadhaar));
        $c = 0;
        foreach ($array as $i => $digit) {
            $c = self::$d[$c][self::$p[$i % 8][$digit]];
        }

        return $c === 0;
    }

    public static function checkDuplicateGlobally($aadhaar)
    {
        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => "http://172.25.157.68/dupcheck/api/check-duplicate",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => "POST",
            CURLOPT_POSTFIELDS => json_encode(["aadhaar_no" => $aadhaar]),
            CURLOPT_HTTPHEADER => [
                "Content-Type: application/json",
                "x-api-key: c6e1c4b2-4f3f-4d2e-b3fb-7c9f0c8f6a51"
            ],
        ]);
        $response = curl_exec($curl);

        if (curl_errno($curl)) {
            $error_msg = curl_error($curl);
            \Illuminate\Support\Facades\Log::error('Aadhaar duplicate check cURL error: ' . $error_msg);
            // curl_close() deprecated since PHP 8.5 (no effect since PHP 8.0)
            return [
                'status' => false,
                'message' => 'The Aadhaar verification server is currently unreachable. Please try again later. (আধার যাচাই করার সার্ভারের সাথে সংযোগ করা যাচ্ছে না। অনুগ্রহ করে পরে আবার চেষ্টা করুন)'
            ];
        }
        // curl_close() deprecated since PHP 8.5 (no effect since PHP 8.0)

        $response = json_decode($response, true);
        if (!empty($response['is_duplicate'])) {
            return [
                'status' => false,
                'message' => 'This Aadhaar number is already registered.'
            ];
        }

        return [
            'status' => true,
            'message' => ''
        ];
    }
    public static function checkRevertedDuplicateGlobally($aadhaar)
    {
        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => "http://172.25.157.68/dupcheck/api/check-duplicate",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => "POST",
            CURLOPT_POSTFIELDS => json_encode(["aadhaar_no" => $aadhaar]),
            CURLOPT_HTTPHEADER => [
                "Content-Type: application/json",
                "x-api-key: c6e1c4b2-4f3f-4d2e-b3fb-7c9f0c8f6a51"
            ],
        ]);
        $response = curl_exec($curl);

        if (curl_errno($curl)) {
            $error_msg = curl_error($curl);
            \Illuminate\Support\Facades\Log::error('Aadhaar duplicate check cURL error: ' . $error_msg);
            // curl_close() deprecated since PHP 8.5 (no effect since PHP 8.0)
            return [
                'status' => false,
                'message' => 'The Aadhaar verification server is currently unreachable. Please try again later. (আধার যাচাই করার সার্ভারের সাথে সংযোগ করা যাচ্ছে না। অনুগ্রহ করে পরে আবার চেষ্টা করুন)'
            ];
        }
        // curl_close() deprecated since PHP 8.5 (no effect since PHP 8.0)

        $response = json_decode($response, true);
        if (!empty($response['is_duplicate'])) {
            $duplicateIds = [];
            if (!empty($response['matches']) && is_array($response['matches'])) {
                foreach ($response['matches'] as $match) {
                    if (!empty($match['data']['id'])) {
                        $duplicateIds[] = $match['data']['id'];
                    }
                }
            }
            
            return [
                'status' => false,
                'message' => 'This Aadhaar number is already registered.',
                'duplicate_ids' => $duplicateIds
            ];
        }

        return [
            'status' => true,
            'message' => ''
        ];
    }
    
}
