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

    #[Layout('components.layouts.app')]
    public function render()
    {
        return view('livewire.aadhaar-tester');
    }
}

