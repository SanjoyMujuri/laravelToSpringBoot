<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Barryvdh\DomPDF\Facade\Pdf;

class GenerateConstituencyPdfReport extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'report:generate-constituency-pdf
                            {--constituencies=* : Constituency numbers to process (e.g. --constituencies=1 --constituencies=2)}
                            {--output=         : Output directory path for PDF files}
                            {--chunk=2000      : Number of rows per PDF part (default: 2000)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate Assembly Constituency PDF reports (optimized for 1-1.5 lakh rows per constituency).';

    /**
     * Default array of target constituency numbers.
     * Leave empty [] to process all constituencies automatically.
     *
     * @var array<string>
     */
    protected array $targetConstituencies = ['1', '2', '3'];

    /**
     * Default output directory for generated PDFs.
     * Resolved at runtime via storage_path() so it always points to
     * {project}/storage/app/constituency-pdf-reports/
     *
     * @var string
     */
    protected string $defaultOutputDir = 'app/constituency-pdf-reports';

    /**
     * Table name.
     *
     * @var string
     */
    protected string $tableName = 'cross_check.ac_wise_beneficiary_details_consolidate';

    /**
     * DB connection name for the consolidated read replica.
     *
     * @var string
     */
    protected string $dbConnection = 'psql_conRead';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        // Increase resource limits for large dataset processing
        ini_set('memory_limit', '1024M');
        set_time_limit(0);

        // Determine target constituencies
        $cliConstituencies = array_filter($this->option('constituencies'));
        $constituenciesToProcess = !empty($cliConstituencies)
            ? array_values($cliConstituencies)
            : $this->targetConstituencies;

        $customOutputDir = $this->option('output');
        // If a custom path is given use it as-is; otherwise resolve inside storage/
        $outputDirectory = !empty($customOutputDir)
            ? rtrim($customOutputDir, '/\\')
            : storage_path($this->defaultOutputDir);
        $chunkSize = max(500, (int) ($this->option('chunk') ?? 2000));

        if (!File::exists($outputDirectory)) {
            File::makeDirectory($outputDirectory, 0755, true, true);
        }

        $this->info("Output directory : {$outputDirectory}");
        $this->info("Chunk size       : {$chunkSize} rows / PDF part");
        $this->info("Constituencies   : " . implode(', ', $constituenciesToProcess));
        $this->newLine();

        // Resolve all distinct constituencies to process
        $allConstituencies = $this->resolveConstituencies($constituenciesToProcess);

        if (empty($allConstituencies)) {
            $this->warn('No matching constituencies found in the database.');
            return 0;
        }

        $total = count($allConstituencies);
        $progress = $this->output->createProgressBar($total);
        $progress->setFormat(" %current%/%max% [%bar%] %percent:3s%%  %elapsed:6s%/%estimated:-6s%  %memory:6s%  %message%");
        $progress->setMessage('Starting...');
        $progress->start();

        $batchStart = microtime(true);

        foreach ($allConstituencies as $idx => $info) {
            $groupKey = (string) $info->assembly_constituency_no;
            $assemblyText = (string) $info->assembly_text;

            $progress->setMessage("Constituency {$assemblyText} ({$groupKey})");

            $this->processConstituency($groupKey, $assemblyText, $chunkSize, $outputDirectory);

            $progress->advance();

            // Trigger GC after each constituency to free memory
            gc_collect_cycles();
        }

        $progress->finish();
        $this->newLine(2);

        $elapsed = number_format(microtime(true) - $batchStart, 2);
        $this->info("All PDF files generated in {$elapsed}s  →  {$outputDirectory}");

        return 0;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Helpers
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Resolve the distinct constituency list from the database.
     * If $targetConstituencies is non-empty, filter to that set.
     */
    protected function resolveConstituencies(array $targetConstituencies): array
    {
        $query = DB::connection($this->dbConnection)
            ->table($this->tableName . ' as fm')
            ->join('cross_check.mas_assemblies as ma', 'fm.assembly_constituency_no', '=', DB::raw('ma.id::text'))
            ->whereNotNull('fm.assembly_constituency_no')
            ->where('fm.assembly_constituency_no', '<>', '')
            ->selectRaw('fm.assembly_constituency_no, ma.text as assembly_text')
            ->distinct()
            ->orderBy('fm.assembly_constituency_no');

        if (!empty($targetConstituencies)) {
            $query->whereIn('fm.assembly_constituency_no', $targetConstituencies);
        }

        return $query->get()->toArray();
    }

    /**
     * Process a single constituency:
     *  - Stream rows via cursor()
     *  - Accumulate metrics in one pass
     *  - Buffer rows into chunks, generate one PDF part per chunk
     */
    protected function processConstituency(
        string $groupKey,
        string $assemblyText,
        int $chunkSize,
        string $outputDirectory
    ): void {
        $metrics = [
            'total_members' => 0,
            'june_payment_count' => 0,
            'july_payment_count' => 0,
            'under_enquiry_count' => 0,
            'jks_non_null_count' => 0,
            'rejected_count' => 0,
        ];

        // We'll collect rows into a chunk buffer, then flush to PDF
        $chunkBuffer = [];
        $partNumber = 1;
        $safeKey = preg_replace('/[^a-zA-Z0-9]/', '_', $groupKey);

        // ── Per-constituency subfolder ────────────────────────────────────────
        // Files are stored at: storage/app/constituency-pdf-reports/{safeKey}/
        $constituencyDir = rtrim($outputDirectory, '/\\') . DIRECTORY_SEPARATOR . $safeKey;
        if (!File::exists($constituencyDir)) {
            File::makeDirectory($constituencyDir, 0755, true, true);
        }

        // ── Cover page data ───────────────────────────────────────────────────
        // We need metrics for the cover, but they're computed during streaming.
        // Strategy: stream once, collect chunk buffers as files, then prepend a cover.
        // We'll use temp files for parts, generate cover last, then rename.
        $tempPartFiles = [];

        // ── Stream rows ───────────────────────────────────────────────────────
        $cursor = $this->buildCursor($groupKey);

        foreach ($cursor as $row) {
            $rowArr = (array) $row;

            // Update metrics in this pass (no double loop)
            $metrics['total_members']++;
            if ($this->isTruthy($rowArr['june_payment'] ?? null))
                $metrics['june_payment_count']++;
            if ($this->isTruthy($rowArr['july_payment'] ?? null))
                $metrics['july_payment_count']++;
            if ($this->isTruthy($rowArr['under_enquiry'] ?? null))
                $metrics['under_enquiry_count']++;

            $jksId = isset($rowArr['jks_id']) ? trim((string) $rowArr['jks_id']) : '';
            if ($jksId !== '' && !in_array(strtolower($jksId), ['', 'none', 'null'])) {
                $metrics['jks_non_null_count']++;
            }

            $nextRole = $rowArr['next_level_role_id'] ?? null;
            if ($nextRole !== null && is_numeric($nextRole) && (int) $nextRole < 0) {
                $metrics['rejected_count']++;
            }

            $chunkBuffer[] = $rowArr;

            // Once the buffer is full, write a PDF part
            if (count($chunkBuffer) >= $chunkSize) {
                $tempPartFiles[] = $this->generateDataPartPdf(
                    $groupKey,
                    $assemblyText,
                    $chunkBuffer,
                    $partNumber,
                    $safeKey,
                    $constituencyDir
                );
                $partNumber++;
                $chunkBuffer = [];
                gc_collect_cycles();
            }
        }

        // Flush remaining rows
        if (!empty($chunkBuffer)) {
            $tempPartFiles[] = $this->generateDataPartPdf(
                $groupKey,
                $assemblyText,
                $chunkBuffer,
                $partNumber,
                $safeKey,
                $constituencyDir
            );
            $chunkBuffer = [];
            gc_collect_cycles();
        }

        // ── Generate cover page ───────────────────────────────────────────────
        $coverFile = $this->generateCoverPdf($groupKey, $assemblyText, $metrics, $safeKey, $constituencyDir);

        // Prepend cover to the list
        array_unshift($tempPartFiles, $coverFile);

        // The final files are already saved in outputDirectory with part numbers.
        // If there is only 1 part (cover + 1 data), you could rename, but for
        // large datasets multi-part is intentional — no merging needed.
        unset($tempPartFiles);
    }

    /**
     * Build a streaming cursor query for one constituency.
     */
    protected function buildCursor(string $groupKey): \Generator
    {
        $sql = "
            SELECT 
                concat(fm.lgd_district_code::text, fm.app_serial::text) AS app_serial,
                fm.member_name,
                fm.mobile_no,
                d.name  AS district_name,
                b.name  AS block_name,
                p.name  AS panchayat_name,
                fm.address,
                ma.text AS assembly_text,
                fm.lb_data_paid_apy as june_payment,
                fm.under_enquiry,
                fm.next_level_role_id,
                fm.jks_id,
                fm.assembly_constituency_no,
                CASE 
                    WHEN fm.next_level_role_id < 0 THEN 'District Rejected'
                    WHEN fm.jks_id IS NOT NULL AND fm.jks_id = '0000000000000' THEN 'Offline Now Digitized'
                    WHEN fm.jks_id IS NOT NULL AND fm.jks_id <> '0000000000000' THEN 'JKS'
                    WHEN fm.under_enquiry = TRUE THEN 'Under Enquiry'
                    ELSE NULL
                END AS beneficiary_status,
                CASE 
                    WHEN fm.next_level_role_id < 0  THEN 'District Rejected'
                    WHEN fm.next_level_role_id > 0  AND fm.next_level_role_id < 10 THEN 'Reverted for Correction'
                    WHEN fm.next_level_role_id = 10 THEN 'Submitted'
                    WHEN fm.next_level_role_id > 10 AND fm.next_level_role_id < 20 THEN 'Verification Pending'
                    WHEN fm.next_level_role_id >= 20 AND fm.next_level_role_id < 30 THEN 'Verified - Approval Pending'
                    WHEN fm.next_level_role_id = 30 THEN 'Approved'
                    ELSE NULL
                END AS applicatation_stat
            FROM {$this->tableName} fm
            JOIN public.districts d    ON fm.lgd_district_code  = d.lgd_code::numeric
            JOIN public.blocks b       ON fm.lgd_block_mc_code  = b.lgd_code::int
            JOIN public.panchayats p   ON fm.lgd_gp_ward_code   = p.lgd_code::int
            JOIN cross_check.mas_assemblies ma ON fm.assembly_constituency_no = ma.id::text
            WHERE fm.assembly_constituency_no = ?
            ORDER BY fm.lgd_district_code, fm.lgd_block_mc_code, fm.lgd_gp_ward_code, fm.family_id
        ";

        // Use raw PDO cursor to avoid loading all rows into memory
        $pdo = DB::connection($this->dbConnection)->getPdo();
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$groupKey]);

        while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
            yield $row;
        }
    }

    /**
     * Render and save the cover-page PDF.
     */
    protected function generateCoverPdf(
        string $groupKey,
        string $assemblyText,
        array $metrics,
        string $safeKey,
        string $outputDirectory
    ): string {
        $filename = "{$outputDirectory}/report_{$safeKey}_part_cover.pdf";

        $pdf = Pdf::loadView('pdf.constituency-report-cover', [
            'groupKey' => $groupKey,
            'assemblyText' => $assemblyText,
            'metrics' => $metrics,
        ])->setPaper('letter', 'landscape');

        File::put($filename, $pdf->output());
        unset($pdf);

        return $filename;
    }

    /**
     * Render and save one data-chunk PDF part.
     *
     * @param array $rows Slice of rows for this part
     */
    protected function generateDataPartPdf(
        string $groupKey,
        string $assemblyText,
        array $rows,
        int $partNumber,
        string $safeKey,
        string $outputDirectory
    ): string {
        $filename = "{$outputDirectory}/report_{$safeKey}_part_{$partNumber}.pdf";

        $pdf = Pdf::loadView('pdf.constituency-report-data', [
            'groupKey' => $groupKey,
            'assemblyText' => $assemblyText,
            'rows' => $rows,
            'partNumber' => $partNumber,
        ])->setPaper('letter', 'landscape');

        // DomPDF tuning for large tables
        $pdf->getDomPDF()->set_option('isHtml5ParserEnabled', true);
        $pdf->getDomPDF()->set_option('isRemoteEnabled', false);
        $pdf->getDomPDF()->set_option('defaultFont', 'Helvetica');

        File::put($filename, $pdf->output());
        unset($pdf, $rows);

        return $filename;
    }

    /**
     * Check if a DB boolean value is truthy (handles PostgreSQL 't'/'f' strings).
     */
    protected function isTruthy(mixed $val): bool
    {
        return in_array($val, [true, 't', 'True', 1, '1', 'true'], true);
    }
}
