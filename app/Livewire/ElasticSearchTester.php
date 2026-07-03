<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Http;
use Exception;

class ElasticSearchTester extends Component
{
    use WithFileUploads;

    // ELK Configurations
    public $elkHost = 'http://172.25.145.141:9200';
    public $elkIndex = 'apy_july';
    public $elkUsername = '';
    public $elkPassword = '';

    // Single Search Form
    public $searchField = 'aadhaar_no';
    public $searchValue = '838318341138';

    // Bulk Search Form
    public $uploadFile;
    public $csvHeaders = [];
    public $selectedColumn = '';

    // Results & Statuses
    public $connectionStatus = '';
    public $connectionError = '';
    public $singleResult = null;
    public $bulkResults = [];
    public $isProcessing = false;
    public $timeTaken = 0;
    public $errorMessage = '';

    public function mount()
    {
        // Try to get default configurations from services if available
        if (config('services.elk.host')) {
            $this->elkHost = config('services.elk.host');
        }
        if (config('services.elk.username')) {
            $this->elkUsername = config('services.elk.username');
        }
        if (config('services.elk.password')) {
            $this->elkPassword = config('services.elk.password');
        }

        $this->testConnection();
    }

    public function testConnection()
    {
        $this->connectionStatus = '';
        $this->connectionError = '';

        if (empty($this->elkHost)) {
            $this->connectionError = 'Connection failed: Host URL is empty';
            return;
        }

        try {
            $url = rtrim($this->elkHost, '/') . '/';
            
            $request = Http::withoutVerifying();
            if (!empty($this->elkUsername)) {
                $request = $request->withBasicAuth($this->elkUsername, $this->elkPassword);
            }
            
            $response = $request->get($url);
            
            if ($response->successful()) {
                $data = $response->json();
                $tagline = $data['tagline'] ?? 'Elasticsearch';
                $version = $data['version']['number'] ?? '';
                $this->connectionStatus = 'Connected Successfully: ' . $tagline . ($version ? ' (v' . $version . ')' : '');
            } else {
                $this->connectionError = 'Connection failed: HTTP Status ' . $response->status();
            }
        } catch (\Throwable $e) {
            $this->connectionError = 'Connection failed: ' . $e->getMessage();
        }
    }

    public function runSingleSearch()
    {
        $this->reset(['singleResult', 'errorMessage', 'timeTaken']);

        $this->validate([
            'elkHost' => 'required|url',
            'elkIndex' => 'required|string',
            'searchField' => 'required|string',
            'searchValue' => 'required|string',
        ]);

        $start = microtime(true);

        try {
            $url = rtrim($this->elkHost, '/') . '/' . trim($this->elkIndex, '/') . '/_search';
            
            $request = Http::withoutVerifying();
            if (!empty($this->elkUsername)) {
                $request = $request->withBasicAuth($this->elkUsername, $this->elkPassword);
            }
            
            $response = $request->post($url, [
                'query' => [
                    'match' => [
                        $this->searchField => $this->searchValue
                    ]
                ]
            ]);

            if ($response->successful()) {
                $this->singleResult = $response->json();
            } else {
                $this->errorMessage = 'Search failed: HTTP Status ' . $response->status() . ' - ' . $response->body();
            }
            $this->timeTaken = round((microtime(true) - $start) * 1000, 2);
        } catch (\Throwable $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function updatedUploadFile()
    {
        $this->reset(['csvHeaders', 'selectedColumn', 'errorMessage']);

        $this->validate([
            'uploadFile' => 'required|max:10240' // 10MB limit
        ]);

        $path = $this->uploadFile->getRealPath();
        $extension = strtolower($this->uploadFile->getClientOriginalExtension());

        if ($extension === 'csv' || $extension === 'txt') {
            $handle = fopen($path, 'r');
            if ($handle !== false) {
                if ($extension === 'csv') {
                    $this->csvHeaders = fgetcsv($handle);
                    if ($this->csvHeaders) {
                        $this->csvHeaders = array_map('trim', $this->csvHeaders);
                        // Auto-select a column if it matches typical Aadhaar names
                        foreach ($this->csvHeaders as $header) {
                            if (preg_match('/(aadhaar|aadhar|card|no|number|uid)/i', $header)) {
                                $this->selectedColumn = $header;
                                break;
                            }
                        }
                        if (empty($this->selectedColumn) && !empty($this->csvHeaders)) {
                            $this->selectedColumn = $this->csvHeaders[0];
                        }
                    }
                } else {
                    $this->csvHeaders = [];
                }
                fclose($handle);
            }
        }
    }

    public function runBulkSearch()
    {
        $this->reset(['bulkResults', 'errorMessage', 'timeTaken']);

        $this->validate([
            'elkHost' => 'required|url',
            'elkIndex' => 'required|string',
            'searchField' => 'required|string',
            'uploadFile' => 'required'
        ]);

        $start = microtime(true);
        $this->isProcessing = true;

        try {
            $path = $this->uploadFile->getRealPath();
            $extension = strtolower($this->uploadFile->getClientOriginalExtension());
            $searchValues = [];

            if ($extension === 'csv') {
                $handle = fopen($path, 'r');
                if ($handle !== false) {
                    $headers = fgetcsv($handle);
                    $headers = array_map('trim', $headers);
                    $columnIndex = array_search($this->selectedColumn, $headers);

                    if ($columnIndex === false) {
                        $columnIndex = 0; // fallback to first column
                    }

                    while (($row = fgetcsv($handle)) !== false) {
                        if (isset($row[$columnIndex])) {
                            $val = trim($row[$columnIndex]);
                            if ($val !== '') {
                                $searchValues[] = $val;
                            }
                        }
                    }
                    fclose($handle);
                }
            } else if ($extension === 'txt') {
                $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
                foreach ($lines as $line) {
                    $val = trim($line);
                    if ($val !== '') {
                        $searchValues[] = $val;
                    }
                }
            } else {
                throw new Exception("Unsupported file type. Please upload a CSV or TXT file.");
            }

            if (empty($searchValues)) {
                throw new Exception("No search values found in the file.");
            }

            // Remove duplicate search values to optimize queries
            $searchValues = array_values(array_unique($searchValues));

            // Execute batched searches
            $chunks = array_chunk($searchValues, 500); // 500 per chunk
            $allHits = [];

            $url = rtrim($this->elkHost, '/') . '/' . trim($this->elkIndex, '/') . '/_search';

            foreach ($chunks as $chunk) {
                try {
                    $request = Http::withoutVerifying();
                    if (!empty($this->elkUsername)) {
                        $request = $request->withBasicAuth($this->elkUsername, $this->elkPassword);
                    }
                    
                    $response = $request->post($url, [
                        'query' => [
                            'terms' => [
                                $this->searchField => $chunk
                            ]
                        ],
                        'size' => 5000
                    ]);

                    if ($response->successful()) {
                        $resArray = $response->json();
                        if (isset($resArray['hits']['hits'])) {
                            $allHits = array_merge($allHits, $resArray['hits']['hits']);
                        }
                    }
                } catch (\Throwable $e) {
                    // Ignore transient failures to proceed with other chunks
                }
            }

            // Map results
            $mappedResults = [];
            foreach ($searchValues as $val) {
                $matches = [];
                foreach ($allHits as $hit) {
                    $source = $hit['_source'] ?? [];
                    if (isset($source[$this->searchField]) && trim($source[$this->searchField]) === $val) {
                        $matches[] = $source;
                    }
                }

                $mappedResults[] = [
                    'search_value' => $val,
                    'status' => count($matches) > 0 ? 'Matched' : 'Not Matched',
                    'match_count' => count($matches),
                    'matches' => $matches
                ];
            }

            $this->bulkResults = $mappedResults;
            $this->timeTaken = round((microtime(true) - $start) * 1000, 2);
        } catch (\Throwable $e) {
            $this->errorMessage = $e->getMessage();
        } finally {
            $this->isProcessing = false;
        }
    }

    public function exportBulkResults()
    {
        if (empty($this->bulkResults)) {
            return;
        }

        return response()->streamDownload(function () {
            $file = fopen('php://output', 'w');

            // First, find all unique keys across all matched documents to build headers dynamically
            $allKeys = [];
            foreach ($this->bulkResults as $row) {
                foreach ($row['matches'] as $match) {
                    foreach (array_keys($match) as $key) {
                        if (!in_array($key, $allKeys)) {
                            $allKeys[] = $key;
                        }
                    }
                }
            }

            // Standard headers + dynamic fields
            $headers = array_merge(['Search Value', 'Search Status', 'Match Index'], $allKeys);
            fputcsv($file, $headers);

            foreach ($this->bulkResults as $row) {
                if ($row['match_count'] === 0) {
                    // Output a single row with "Not Matched" status
                    $rowData = [$row['search_value'], 'Not Matched', 0];
                    // Fill remaining columns with empty values
                    foreach ($allKeys as $key) {
                        $rowData[] = '';
                    }
                    fputcsv($file, $rowData);
                } else {
                    // Output a row for each match
                    foreach ($row['matches'] as $idx => $match) {
                        $rowData = [$row['search_value'], 'Matched', $idx + 1];
                        foreach ($allKeys as $key) {
                            $rowData[] = $match[$key] ?? '';
                        }
                        fputcsv($file, $rowData);
                    }
                }
            }
            fclose($file);
        }, 'es_search_results_' . now()->format('Ymd_His') . '.csv');
    }

    public function render()
    {
        return view('livewire.elastic-search-tester');
    }
}
