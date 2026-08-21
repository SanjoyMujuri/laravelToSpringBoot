<?php

namespace App\Http\Controllers;

use App\Services\DocumentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ClaimGrievanceController extends Controller
{
    /**
     * Grievance & Claim Processing (Verifier) View
     */
    public function grievanceClaimProcessing(Request $request)
    {
        return view('claim-grievance.grievance-claim-processing');
    }

    /**
     * Grievance & Claim Approval (Approver) View
     */
    public function grievanceClaimApproval(Request $request)
    {
        return view('claim-grievance.grievance-claim-approval');
    }

    /**
     * Download / View Grievance & Claim Document
     */
    public function viewDocument($documentId, $lgd_district_code = null)
    {
        $documentId = trim((string) $documentId);

        if (empty($documentId)) {
            return response('Document ID is required.', 400);
        }

        // Check local disk file first
        $possiblePaths = [
            storage_path('app/' . $documentId),
            storage_path('app/public/' . $documentId),
            public_path($documentId),
            public_path('storage/' . $documentId),
        ];

        foreach ($possiblePaths as $path) {
            if (file_exists($path) && is_file($path)) {
                return response()->file($path);
            }
        }

        // Fetch from Document Storage Service
        try {
            $documentService = app(DocumentService::class);
            $response = $documentService->downloadDocument($documentId);

            if ($response->successful()) {
                $fileData = $response->body();
                $contentType = $response->header('Content-Type');
                $typeString = is_array($contentType) ? ($contentType[0] ?? '') : ($contentType ?? '');

                if (empty($typeString) || str_contains($typeString, 'octet-stream') || str_contains($typeString, 'text/plain')) {
                    if (str_starts_with($fileData, '%PDF-')) {
                        $typeString = 'application/pdf';
                    } elseif (str_starts_with($fileData, "\xFF\xD8\xFF")) {
                        $typeString = 'image/jpeg';
                    } elseif (str_starts_with($fileData, "\x89PNG\x0D\x0A\x1A\x0A")) {
                        $typeString = 'image/png';
                    } elseif (str_starts_with($fileData, 'GIF87a') || str_starts_with($fileData, 'GIF89a')) {
                        $typeString = 'image/gif';
                    } elseif (str_starts_with($fileData, 'RIFF') && substr($fileData, 8, 4) === 'WEBP') {
                        $typeString = 'image/webp';
                    } else {
                        $typeString = 'application/pdf';
                    }
                }

                return response($fileData, 200)
                    ->header('Content-Type', $typeString)
                    ->header('Content-Disposition', 'inline; filename="document_' . $documentId . '"');
            }

            return response('Document not found or inaccessible in Document Storage.', 404);
        } catch (\Throwable $e) {
            Log::error("Failed fetching grievance/claim document {$documentId}: " . $e->getMessage());
            return response('Error fetching document: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Aliases for alternative method names
     */
    public function processing(Request $request)
    {
        return $this->grievanceClaimProcessing($request);
    }

    public function approval(Request $request)
    {
        return $this->grievanceClaimApproval($request);
    }

    public function processingIndex(Request $request)
    {
        return $this->grievanceClaimProcessing($request);
    }

    public function approverIndex(Request $request)
    {
        return $this->grievanceClaimApproval($request);
    }

    public function grievanceClaimMis(Request $request)
    {
        return view('claim-grievance.grievance-claim-mis');
    }
}
