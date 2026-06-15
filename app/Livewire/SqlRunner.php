<?php

namespace App\Livewire;

use Livewire\Component;
use Illuminate\Support\Facades\DB;
use Exception;

class SqlRunner extends Component
{
    public $query = '';
    public $results = [];
    public $columns = [];
    public $error = '';
    public $time = 0;

    public function runQuery()
    {
        $this->reset(['results', 'columns', 'error', 'time']);

        if (empty(trim($this->query))) {
            $this->error = 'Please enter a valid SQL query.';
            return;
        }

        try {
            $start = microtime(true);
            
            $isSelect = stripos(trim($this->query), 'select') === 0 || stripos(trim($this->query), 'show') === 0 || stripos(trim($this->query), 'explain') === 0;

            if ($isSelect) {
                $results = DB::select($this->query);
                // Convert stdClass to arrays
                $this->results = array_map(function($item) {
                    return (array) $item;
                }, $results);
                
                if (count($this->results) > 0) {
                    $this->columns = array_keys($this->results[0]);
                }
            } else {
                $affected = DB::statement($this->query);
                $this->results = [['Message' => 'Query executed successfully.']];
                $this->columns = ['Message'];
            }
            
            $this->time = round((microtime(true) - $start) * 1000, 2);

        } catch (Exception $e) {
            $this->error = $e->getMessage();
        }
    }

    public function render()
    {
        return view('livewire.sql-runner');
    }
}
