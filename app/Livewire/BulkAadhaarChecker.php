<?php

namespace App\Livewire;

use Livewire\Component;
use App\Helpers\AadhaarHelper;

class BulkAadhaarChecker extends Component
{

    public string $currentAadhaar = '';

    public array $entries = [];
    public bool $isChecking = false;
    public function addAadhaar(): void
    {
        $aadhaar = trim($this->currentAadhaar);
        if (!preg_match('/^\d{12}$/', $aadhaar)) {
            $this->addError('currentAadhaar', 'Please enter a valid 12-digit Aadhaar number.');
            return;
        }
        if (!AadhaarHelper::validate($aadhaar)) {
            $this->addError('currentAadhaar', 'Invalid Aadhaar checksum. Please re-check the number.');
            return;
        }

        foreach ($this->entries as $entry) {
            if ($entry['aadhaar'] === $aadhaar) {
                $this->addError('currentAadhaar', 'This Aadhaar number is already added to the list.');
                return;
            }
        }
        $this->entries[] = [
            'aadhaar'  => $aadhaar,
            'status'   => null,   // not checked yet
            'message'  => '',
        ];
        $this->currentAadhaar = '';
        $this->resetErrorBag('currentAadhaar');
    }

    public function removeEntry(int $index): void
    {
        array_splice($this->entries, $index, 1);
        $this->entries = array_values($this->entries);
    }

    public function checkAll(): void
    {
        if (empty($this->entries)) {
            return;
        }
        $this->isChecking = true;
        foreach ($this->entries as $i => $entry) {
            if ($entry['status'] !== null) {
                continue;
            }

            $result = AadhaarHelper::checkDuplicateGlobally($entry['aadhaar']);

            if ($result['status'] === true) {
                $this->entries[$i]['status']  = 'available';
                $this->entries[$i]['message'] = 'Available — not registered in the portal.';
            } else {
                $message = $result['message'] ?? 'Could not verify.';
                $isServerError = str_contains($message, 'unreachable') || str_contains($message, 'সংযোগ');
                $this->entries[$i]['status']  = $isServerError ? 'error' : 'duplicate';
                $this->entries[$i]['message'] = $message;
            }
        }

        $this->isChecking = false;
    }

    public function recheckEntry(int $index): void
    {
        if (!isset($this->entries[$index])) {
            return;
        }
        $this->entries[$index]['status']  = null;
        $this->entries[$index]['message'] = '';
        $result = AadhaarHelper::checkDuplicateGlobally($this->entries[$index]['aadhaar']);
        if ($result['status'] === true) {
            $this->entries[$index]['status']  = 'available';
            $this->entries[$index]['message'] = 'Available — not registered in the portal.';
        } else {
            $message = $result['message'] ?? 'Could not verify.';
            $isServerError = str_contains($message, 'unreachable') || str_contains($message, 'সংযোগ');
            $this->entries[$index]['status']  = $isServerError ? 'error' : 'duplicate';
            $this->entries[$index]['message'] = $message;
        }
    }

    public function clearAll(): void
    {
        $this->entries        = [];
        $this->currentAadhaar = '';
        $this->resetErrorBag();
    }
    public function render()
    {
        return view('livewire.bulk-aadhaar-checker');
    }
}
