<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\Attributes\Layout;
use App\Helpers\AadhaarHelper;

class AadhaarTester extends Component
{
    public $aadhaar = '';
    public $response = null;
    public $responseType = '';

    public function validateAadhaar()
    {
        $this->responseType = 'Validate';
        $this->response = AadhaarHelper::validate($this->aadhaar);
    }

    public function checkDuplicate()
    {
        $this->responseType = 'Check Duplicate Globally';
        $this->response = AadhaarHelper::checkDuplicateGlobally($this->aadhaar);
    }

    public function checkRevertedDuplicate()
    {
        $this->responseType = 'Check Reverted Duplicate Globally';
        $this->response = AadhaarHelper::checkRevertedDuplicateGlobally($this->aadhaar);
    }

    public function checkRawResponse()
    {
        $this->responseType = 'Raw API Response';
        
        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => "http://172.25.157.68/dupcheck/api/check-duplicate",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => "POST",
            CURLOPT_POSTFIELDS => json_encode(["aadhaar_no" => $this->aadhaar]),
            CURLOPT_HTTPHEADER => [
                "Content-Type: application/json",
                "x-api-key: c6e1c4b2-4f3f-4d2e-b3fb-7c9f0c8f6a51"
            ],
        ]);
        $response = curl_exec($curl);
        
        if (curl_errno($curl)) {
            $this->response = ['error' => curl_error($curl)];
        } else {
            $this->response = json_decode($response, true);
        }
        // curl_close() deprecated since PHP 8.5 (no effect since PHP 8.0)
    }

    #[Layout('components.layouts.app')]
    public function render()
    {
        return view('livewire.aadhaar-tester');
    }
}

