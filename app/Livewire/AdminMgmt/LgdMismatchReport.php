<?php

namespace App\Livewire\AdminMgmt;

use Livewire\Component;
use App\Models\District;
use App\Models\Subdivision;
use App\Models\Municipality;
use App\Models\Ward;
use App\Models\Block;
use App\Models\Panchayat;

class LgdMismatchReport extends Component
{
    public $entityType = 'District';
    public $mismatches = [];
    public $loading = false;
    public $hasRun = false;

    public function checkMismatches()
    {
        $this->mismatches = [];
        $this->hasRun = true;
        
        $entities = [
            'District' => [
                'file' => 'districts.js',
                'model' => District::class
            ],
            'Subdivision' => [
                'file' => 'subdistricts.js',
                'model' => Subdivision::class
            ],
            'Municipality' => [
                'file' => 'ulbs.js',
                'model' => Municipality::class
            ],
            'Ward' => [
                'file' => 'ulb_wards.js',
                'model' => Ward::class
            ],
            'Block' => [
                'file' => 'blocks.js',
                'model' => Block::class
            ],
            'Panchayat' => [
                'file' => 'gps.js',
                'model' => Panchayat::class
            ]
        ];

        if (!isset($entities[$this->entityType])) {
            return;
        }

        $config = $entities[$this->entityType];
        $jsData = $this->parseJsFile($config['file']);
        
        $modelClass = $config['model'];
        $dbData = $modelClass::all();

        // Index DB data by ID
        $dbIndexed = [];
        foreach ($dbData as $row) {
            $dbIndexed[$row->id] = $row;
        }

        // Check JS against DB
        $checkedJsIds = [];
        foreach ($jsData as $jsRow) {
            if (!isset($jsRow['id'])) continue; 
            
            $id = $jsRow['id'];
            $jsText = $jsRow['text'] ?? '';
            $checkedJsIds[] = $id;

            if (!isset($dbIndexed[$id])) {
                $this->mismatches[] = [
                    'id' => $id,
                    'js_name' => $jsText,
                    'db_id' => '-',
                    'db_name' => '-',
                    'issue' => 'In JS but missing in DB'
                ];
            } else {
                $dbRow = $dbIndexed[$id];
                $dbName = $dbRow->name ?? '';
                if (strcasecmp(trim($jsText), trim($dbName)) !== 0) {
                    $this->mismatches[] = [
                        'id' => $id,
                        'js_name' => $jsText,
                        'db_id' => $dbRow->id,
                        'db_name' => $dbName,
                        'issue' => 'Name mismatch'
                    ];
                }
            }
        }

        // Check DB against JS
        foreach ($dbIndexed as $id => $dbRow) {
            if (!in_array($id, $checkedJsIds)) {
                $this->mismatches[] = [
                    'id' => '-',
                    'js_name' => '-',
                    'db_id' => $id,
                    'db_name' => $dbRow->name ?? '',
                    'issue' => 'In DB but missing in JS'
                ];
            }
        }
    }

    private function parseJsFile($fileName)
    {
        $path = public_path('js/master-data/' . $fileName);
        if (!file_exists($path)) {
            return [];
        }
        
        $content = file_get_contents($path);
        
        // Match everything inside [...], ignoring the window.masterData = part
        if (preg_match('/\[.*\]/s', $content, $matches)) {
            $arrayStr = $matches[0];
            // Replace unquoted keys (e.g. id: to "id":)
            $arrayStr = preg_replace('/([{,])\s*([a-zA-Z0-9_]+)\s*:/', '$1"$2":', $arrayStr);
            // Replace single quotes with double quotes just in case
            $arrayStr = str_replace("'", "\"", $arrayStr);
            $data = json_decode($arrayStr, true);
            return $data ?: [];
        }
        
        return [];
    }

    public function render()
    {
        return view('livewire.admin-mgmt.lgd-mismatch-report');
    }
}
