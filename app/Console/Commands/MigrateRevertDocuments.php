<?php

namespace App\Console\Commands;

use App\Facades\ZoneDB;
use App\Services\DocumentService;
use Illuminate\Console\Command;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class MigrateRevertDocuments extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'migrate:revert-documents';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Upload local revert documents to central storage and update the database';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting revert documents migration to central storage...');

        if (!Storage::disk('public')->exists('revert_documents')) {
            $this->error('The local directory storage/app/public/revert_documents does not exist.');
            return Command::FAILURE;
        }

        $allFiles = Storage::disk('public')->files('revert_documents');
        $totalFiles = count($allFiles);

        $this->info("Found {$totalFiles} files in the revert_documents directory.");

        $successCount = 0;
        $failureCount = 0;
        $skippedCount = 0;

        $documentService = app(DocumentService::class);

        foreach ($allFiles as $file) {
            $familyId = basename($file);

            if ($familyId === '.gitignore' || empty($familyId)) {
                $skippedCount++;
                continue;
            }

            $this->line("--------------------------------------------------");
            $this->info("Processing local file: {$familyId}");

            // Find HOF Member and connection details by searching in active zones
            $hofMember = null;
            $connFound = null;
            $districtCode = null;

            try {
                foreach (ZoneDB::activeZones() as $zone) {
                    $conn = config("zone_database.zones.{$zone}.zone_read");
                    
                    if (empty($conn)) {
                        continue;
                    }

                    $hof = DB::connection($conn)->table('dbt_apy.family_members')
                        ->where('family_id', $familyId)
                        ->where('is_deleted', false)
                        ->where('is_hof', true)
                        ->select('id', 'lgd_district_code')
                        ->first();

                    if ($hof) {
                        $hofMember = $hof;
                        $connFound = config("zone_database.zones.{$zone}.zone_write");
                        $districtCode = $hof->lgd_district_code;
                        break;
                    }
                }

                // If not found with is_hof, try getting the first member row
                if (!$hofMember) {
                    foreach (ZoneDB::activeZones() as $zone) {
                        $conn = config("zone_database.zones.{$zone}.zone_read");
                        
                        if (empty($conn)) {
                            continue;
                        }

                        $member = DB::connection($conn)->table('dbt_apy.family_members')
                            ->where('family_id', $familyId)
                            ->where('is_deleted', false)
                            ->orderBy('id', 'asc')
                            ->select('id', 'lgd_district_code')
                            ->first();

                        if ($member) {
                            $hofMember = $member;
                            $connFound = config("zone_database.zones.{$zone}.zone_write");
                            $districtCode = $member->lgd_district_code;
                            break;
                        }
                    }
                }
            } catch (\Exception $e) {
                $this->error("Error querying family members for Family ID {$familyId}: " . $e->getMessage());
                $failureCount++;
                continue;
            }

            if (!$hofMember) {
                $this->warn("Skipped: No active member record found in database for Family ID: {$familyId}.");
                $skippedCount++;
                continue;
            }

            $this->info("Found HOF Member ID: {$hofMember->id} in District Code: {$districtCode}");

            // Upload the file to central storage
            $localPath = Storage::disk('public')->path($file);
            
            if (!file_exists($localPath)) {
                $this->error("File does not exist at local path: {$localPath}");
                $failureCount++;
                continue;
            }

            try {
                $mimeType = mime_content_type($localPath) ?: 'application/pdf';
                
                $uploadedFile = new UploadedFile(
                    $localPath,
                    $familyId,
                    $mimeType,
                    null,
                    true // test mode
                );

                $this->line("Uploading to central document storage service...");
                $uploadRes = $documentService->uploadDocument($uploadedFile);
                $apiDocumentId = $uploadRes['result']['documentId'] ?? null;

                if (empty($apiDocumentId)) {
                    throw new \Exception("Upload responded successfully, but returned an empty documentId.");
                }

                $this->info("Upload successful! Document ID: {$apiDocumentId}");

                // Save or update in database
                DB::connection($connFound)->beginTransaction();

                // Mark any old revert/support document for this member as deleted
                DB::connection($connFound)->table('dbt_apy.family_member_documents')
                    ->where('family_member_id', $hofMember->id)
                    ->where('doc_type_id', 124)
                    ->where('is_deleted', 0)
                    ->update([
                        'is_deleted' => 1,
                        'updated_at' => now()
                    ]);

                // Insert the new document mapping with the central document ID
                DB::connection($connFound)->table('dbt_apy.family_member_documents')->insert([
                    'family_member_id' => $hofMember->id,
                    'lgd_district_code' => $districtCode,
                    'doc_type_id' => 124,
                    'response_id' => $apiDocumentId,
                    'is_deleted' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                    'created_by' => 1, // System / Admin
                    'updated_by' => 1,
                ]);

                DB::connection($connFound)->commit();
                $this->info("Database record updated for Family ID: {$familyId}");

                // Backup the local file to avoid double-processing
                if (!Storage::disk('public')->exists('revert_documents_backup')) {
                    Storage::disk('public')->makeDirectory('revert_documents_backup');
                }

                Storage::disk('public')->move($file, 'revert_documents_backup/' . $familyId);
                $this->info("Moved local file to storage/app/public/revert_documents_backup/{$familyId}");
                $successCount++;

            } catch (\Exception $e) {
                if (isset($connFound)) {
                    DB::connection($connFound)->rollBack();
                }
                $this->error("Failed to migrate Family ID {$familyId}: " . $e->getMessage());
                Log::error("Failed to migrate Family ID {$familyId}: " . $e->getMessage());
                $failureCount++;
            }
        }

        $this->line("==================================================");
        $this->info("Migration completed.");
        $this->info("Success: {$successCount} files");
        $this->info("Failed: {$failureCount} files");
        $this->info("Skipped: {$skippedCount} files");

        return Command::SUCCESS;
    }
}
