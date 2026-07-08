<?php

namespace App\Livewire\ProcessApplication;

use App\Facades\ZoneDB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Livewire\Component;

class LocalRevertDocumentsList extends Component
{
    public $selectedDistrict = '';
    public $districtsList = [];

    private function getMasterDataArray($filename, $varName)
    {
        return Cache::rememberForever('master_data_json_' . $filename, function () use ($filename) {
            $filePath = public_path('js/master-data/' . $filename);
            if (! file_exists($filePath)) {
                $filePath = base_path('public/js/master-data/' . $filename);
                if (! file_exists($filePath)) {
                    return [];
                }
            }

            $content = file_get_contents($filePath);
            $startPos = strpos($content, '[');
            $endPos = strrpos($content, ']');
            if ($startPos === false || $endPos === false) {
                return [];
            }
            $jsArrayStr = substr($content, $startPos, $endPos - $startPos + 1);
            $jsonStr = preg_replace('/([{,]\s*)([a-zA-Z_][a-zA-Z0-9_]*)\s*:/', '$1"$2":', $jsArrayStr);
            $jsonStr = preg_replace('/,\s*([}\]])/', '$1', $jsonStr);
            $jsonStr = preg_replace('!/\*.*?\*/!s', '', $jsonStr);
            $jsonStr = preg_replace('!//.*?[\r\n]!', '', $jsonStr);

            $decoded = json_decode($jsonStr, true);

            return is_array($decoded) ? $decoded : [];
        });
    }

    public function mount()
    {
        try {
            $rawDistricts = $this->getMasterDataArray('districts.js', 'districts');
            foreach ($rawDistricts as $d) {
                $this->districtsList[] = [
                    'id' => $d['id'],
                    'name' => strtoupper($d['text']),
                ];
            }

            // Sync with session to prevent ZoneDatabaseManager crashes
            $selectLgd = session('lgd_session');
            if (empty($selectLgd) || !is_array($selectLgd)) {
                $selectLgd = [];
            }

            if (empty($selectLgd['district_id'])) {
                // Default to the first district in the list if missing (for Admins)
                $defaultId = !empty($this->districtsList) ? $this->districtsList[0]['id'] : 19;
                $selectLgd['district_id'] = \Illuminate\Support\Facades\Crypt::encryptString((string)$defaultId);
                session(['lgd_session' => $selectLgd]);
                $this->selectedDistrict = (string)$defaultId;
            } else {
                $this->selectedDistrict = (string) \Illuminate\Support\Facades\Crypt::decryptString($selectLgd['district_id']);
            }
        } catch (\Exception $e) {
            Log::error('Error loading districts in LocalRevertDocumentsList: ' . $e->getMessage());
        }
    }

    public function updatedSelectedDistrict($value)
    {
        if (!empty($value)) {
            try {
                $selectLgd = session('lgd_session');
                if (empty($selectLgd) || !is_array($selectLgd)) {
                    $selectLgd = [];
                }
                $selectLgd['district_id'] = \Illuminate\Support\Facades\Crypt::encryptString((string)$value);
                session(['lgd_session' => $selectLgd]);
            } catch (\Exception $e) {
                Log::error('Error updating session district_id: ' . $e->getMessage());
            }
        }
    }

    public function render()
    {
        $filesList = [];

        if (!empty($this->selectedDistrict)) {
            try {
                $conn = ZoneDB::getReadConnection((int) $this->selectedDistrict);
                
                $documents = DB::connection($conn)->table('dbt_apy.family_member_documents')
                    ->where('doc_type_id', 124)
                    ->where('is_deleted', false)
                    ->where('lgd_district_code', (int) $this->selectedDistrict)
                    ->select([
                        'response_id as document_id',
                        'created_at as uploaded_at',
                        'family_member_id'
                    ])
                    ->orderBy('created_at', 'desc')
                    ->get();

                foreach ($documents as $doc) {
                    $uploadedTime = date('d M Y, h:i A', strtotime($doc->uploaded_at));
                    $isLocal = \Illuminate\Support\Facades\Storage::disk('public')->exists('revert_documents/' . $doc->document_id);

                    $filesList[] = [
                        'family_member_id' => $doc->family_member_id,
                        'document_id' => $doc->document_id,
                        'uploaded_time' => $uploadedTime,
                        'is_local' => $isLocal,
                    ];
                }
            } catch (\Exception $e) {
                Log::error('Error fetching central revert documents for district ' . $this->selectedDistrict . ': ' . $e->getMessage());
            }
        }

        return view('livewire.process-application.local-revert-documents-list', [
            'filesList' => $filesList,
        ]);
    }
}
