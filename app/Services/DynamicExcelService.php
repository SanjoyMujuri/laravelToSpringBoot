<?php

namespace App\Services;

use App\Exports\DynamicTableExport;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Facades\Excel;

class DynamicExcelService
{
    /**
     * Export data to a dynamic Excel file.
     *
     * @param Collection|array $data Data to be exported.
     * @param array $headings Optional headings. If empty, it will try to extract from keys.
     * @param string $fileName Name of the file.
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse
     */
    public function export($data, array $headings = [], string $fileName = 'export.xlsx')
    {
        $collection = is_array($data) ? collect($data) : clone $data;

        // Automatically extract headings from data keys if not provided
        if (empty($headings) && $collection->isNotEmpty()) {
            $firstItem = $collection->first();
            
            if (is_array($firstItem)) {
                $keys = array_keys($firstItem);
            } elseif (is_object($firstItem) && method_exists($firstItem, 'toArray')) {
                $keys = array_keys($firstItem->toArray());
            } elseif (is_object($firstItem)) {
                $keys = array_keys(get_object_vars($firstItem));
            } else {
                $keys = [];
            }

            // Format headings nicely (e.g. 'first_name' -> 'First Name')
            $headings = array_map(function ($key) {
                return ucwords(str_replace('_', ' ', $key));
            }, $keys);
        }

        // Map objects to arrays if necessary because DynamicTableExport just returns collection
        $mappedCollection = $collection->map(function ($item) {
            if (is_array($item)) {
                return $item;
            } elseif (is_object($item) && method_exists($item, 'toArray')) {
                return $item->toArray();
            } elseif (is_object($item)) {
                return get_object_vars($item);
            }
            return [$item];
        });

        // Append timestamp to filename
        $fileNameWithTime = pathinfo($fileName, PATHINFO_FILENAME)
            . '_' . now()->format('Y_m_d_H_i_s')
            . '.xlsx';

        return Excel::download(
            new DynamicTableExport($mappedCollection, $headings),
            $fileNameWithTime
        );
    }

    /**
     * Export data directly from a raw SQL query.
     *
     * @param string $connection Name of the database connection.
     * @param string $sql Raw SQL query.
     * @param array $bindings Query bindings.
     * @param array $headings Custom headings.
     * @param string $fileName Output file name.
     * @param callable|null $mapCallback A callback to transform/format the rows.
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse
     * @throws \Exception
     */
    public function exportFromQuery(
        string $connection,
        string $sql,
        array $bindings = [],
        array $headings = [],
        string $fileName = 'export.xlsx',
        callable $mapCallback = null
    ) {
        // Increase memory and execution limits for massive datasets
        ini_set('memory_limit', '-1');
        ini_set('max_execution_time', '0');

        // Prevent Laravel from keeping query logs in memory
        \Illuminate\Support\Facades\DB::connection($connection)->disableQueryLog();
        
        // Disable Debugbar if it exists, as it consumes massive memory tracking queries
        if (app()->bound('debugbar')) {
            app('debugbar')->disable();
        }

        $fileNameWithTime = pathinfo($fileName, PATHINFO_FILENAME)
            . '_' . now()->format('Y_m_d_H_i_s')
            . '.csv'; // Force CSV for massive datasets

        $tempDir = storage_path('app/livewire-tmp');
        if (!file_exists($tempDir)) {
            mkdir($tempDir, 0755, true);
        }
        $tempFile = $tempDir . '/' . $fileNameWithTime;

        $handle = fopen($tempFile, 'w');
        
        // Add BOM for Excel UTF-8 compatibility
        fwrite($handle, "\xEF\xBB\xBF");

        if (!empty($headings)) {
            fputcsv($handle, $headings, ',', '"', '\\');
        }

        $chunkSize = 5000;
        $chunk = [];
        
        foreach (\Illuminate\Support\Facades\DB::connection($connection)->cursor($sql, $bindings) as $row) {
            $chunk[] = $row;
            if (count($chunk) >= $chunkSize) {
                $mappedChunk = $mapCallback ? call_user_func($mapCallback, $chunk) : $chunk;
                foreach ($mappedChunk as $mappedRow) {
                    fputcsv($handle, (array) $mappedRow, ',', '"', '\\');
                }
                $chunk = [];
            }
        }

        if (count($chunk) > 0) {
            $mappedChunk = $mapCallback ? call_user_func($mapCallback, $chunk) : $chunk;
            foreach ($mappedChunk as $mappedRow) {
                fputcsv($handle, (array) $mappedRow);
            }
        }

        fclose($handle);

        return response()->download($tempFile)->deleteFileAfterSend(true);
    }
}
