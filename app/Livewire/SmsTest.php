<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\Attributes\Layout;
use App\Services\WbIfmsSmsService;

class SmsTest extends Component
{
    public $phoneNumber;
    public $message;
    public $statusMessage;

    protected $rules = [
        'phoneNumber' => 'required|digits:10',
        'message' => 'required|string',
    ];

    public function sendOtp(WbIfmsSmsService $smsService)
    {
        $this->validate();

        $response = $smsService->sendOtp($this->phoneNumber, $this->message);

        if ($response['success']) {
            session()->flash('success', 'SMS sent successfully!');
            $this->statusMessage = 'Success: ' . json_encode($response['body'] ?? []);
        } else {
            session()->flash('error', 'Failed to send SMS.');
            $this->statusMessage = 'Error: ' . $response['message'];
        }
    }

    #[Layout('components.layouts.guest')]
    public function render()
    {
        return view('livewire.sms-test');
    }
}
