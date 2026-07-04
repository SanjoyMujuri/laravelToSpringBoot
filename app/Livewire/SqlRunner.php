<?php

namespace App\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Exception;
use App\Exports\DynamicTableExport;
use Maatwebsite\Excel\Facades\Excel;

class SqlRunner extends Component
{
    public $connection = 'zone1_read';
    public $query = '';
    public $results = [];
    public $columns = [];
    public $error = '';
    public $time = 0;

    public function clear()
    {
        $this->reset(['query', 'results', 'columns', 'error', 'time']);
    }

    public function runQuery($selectedText = null)
    {
        $this->reset(['results', 'columns', 'error', 'time']);

        $allowedConnections = ['zone1_read', 'zone2_read', 'psql_conRead'];
        if (!in_array($this->connection, $allowedConnections)) {
            $this->error = 'Invalid database connection selected.';
            return;
        }

        $queryToRun = !empty(trim($selectedText)) ? $selectedText : $this->query;

        if (empty(trim($queryToRun))) {
            $this->error = 'Please enter a valid SQL query.';
            return;
        }

        try {
            $start = microtime(true);

            // Strip multi-line comments (/* ... */)
            $cleanQuery = preg_replace('!/\*.*?\*/!s', '', $queryToRun);
            // Strip single-line comments (-- or #)
            $cleanQuery = preg_replace('/(--|#)[^\r\n]*/', '', $cleanQuery);
            // Trim any remaining whitespace or newlines
            $cleanQuery = trim($cleanQuery);

            $isSelect = stripos($cleanQuery, 'select') === 0
                || stripos($cleanQuery, 'show') === 0
                || stripos($cleanQuery, 'explain') === 0
                || stripos($cleanQuery, 'with') === 0;

            if (!$isSelect) {
                $this->error = 'Only SELECT queries are allowed.';
                return;
            }

            $results = DB::connection($this->connection)->select($queryToRun);
            // Convert stdClass to arrays
            $this->results = array_map(function ($item) {
                return (array) $item;
            }, $results);

            if (count($this->results) > 0) {
                $this->columns = array_keys($this->results[0]);
            }

            $this->time = round((microtime(true) - $start) * 1000, 2);
        } catch (Exception $e) {
            $this->error = $e->getMessage();
        }
    }

    public function exportExcel()
    {
        if (empty($this->results)) {
            $this->error = 'No results to export.';
            return;
        }

        return Excel::download(
            new DynamicTableExport(collect($this->results), $this->columns),
            'query_results_' . now()->format('Ymd_His') . '.xlsx'
        );
    }

    public function render()
    {
        return view('livewire.sql-runner');
    }
}
