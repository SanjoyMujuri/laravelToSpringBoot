<?php

namespace App\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\Http;

class ElasticSearchTester extends Component
{
    // ELK Configurations
    public $elkHost = 'http://172.25.145.141:9200';
    public $elkIndex = '';
    public $elkUsername = '';
    public $elkPassword = '';

    // Single Search Form
    public $searchField = 'aadhaar_no';
    public $searchValue = '';

    // Results & Statuses
    public $connectionStatus = '';
    public $connectionError = '';
    public $singleResult = null;
    public $timeTaken = 0;
    public $errorMessage = '';

    public function mount()
    {
        if (config('services.elk.host')) {
            $this->elkHost = config('services.elk.host');
        }
        if (config('services.elk.username')) {
            $this->elkUsername = config('services.elk.username');
        }
        if (config('services.elk.password')) {
            $this->elkPassword = config('services.elk.password');
        }
        
        $indices = config('services.elk.indices', []);
        if (!empty($indices)) {
            $this->elkIndex = $indices[0];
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

    public function render()
    {
        return view('livewire.elastic-search-tester');
    }
}
