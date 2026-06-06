<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Http\UploadedFile;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Exception;
use Illuminate\Support\Facades\Auth;

class DocumentService
{
    /**
     * Upload a document to the document storage API.
     *
     * @param string|TemporaryUploadedFile|UploadedFile $file The file to upload
     * @param int|null $createdBy The ID of the user uploading the file
     * @return array Returns the API response
     * @throws Exception If the upload fails or API returns error
     */
    public function uploadDocument($file, $createdBy = null)
    {
        if (app()->environment('local')) {
            return true;
        } else {
            $baseUrl = env('DOC_STORAGE_BASE_URL');
            $appId = env('DOC_STORAGE_APP_ID');
            $clientSecret = env('DOC_STORAGE_CLIENT_SECRET');

            $response = Http::withHeaders([
                'app_id' => $appId,
                'client_secret' => $clientSecret,
            ])->attach(
                'File',
                file_get_contents($file->getRealPath()),
                $file->getClientOriginalName()
            )->post($baseUrl . '/api/Documents/upload', [
                'CreatedBy' => $createdBy ?? Auth::id() ?? 1
            ]);

            if ($response->successful()) {
                $data = $response->json();
                if (isset($data['apiResponseStatus']) && $data['apiResponseStatus'] == 1) {
                    // if ($file instanceof TemporaryUploadedFile) {
                    //     $file->delete();
                    // }
                    return $data;
                } else {

                    // If it's a duplicate but returns documentId, we could potentially just use it.
                    if (isset($data['result']['documentId'])) {
                        // if ($file instanceof TemporaryUploadedFile) {
                        //     $file->delete();
                        // }
                        return $data;
                    }

                    throw new Exception('Upload failed: ' . ($data['message'] ?? 'Unknown API error'));
                }
            } else {
                throw new Exception('Upload failed: API connection error (' . $response->status() . ')');
            }
        }
    }

    /**
     * Download a document from the document storage API.
     *
     * @param string $documentId
     * @return \Illuminate\Http\Client\Response
     */
    public function downloadDocument($documentId)
    {
        $baseUrl = env('DOC_STORAGE_BASE_URL');
        $appId = env('DOC_STORAGE_APP_ID');
        $clientSecret = env('DOC_STORAGE_CLIENT_SECRET');

        return Http::withHeaders([
            'app_id' => $appId,
            'client_secret' => $clientSecret,
        ])->get($baseUrl . "/api/Documents/{$documentId}/download");
    }

    /**
     * Delete a document from the document storage API.
     *
     * @param string $documentId
     * @return \Illuminate\Http\Client\Response
     */
    public function deleteDocument($documentId)
    {
        $baseUrl = env('DOC_STORAGE_BASE_URL');
        $appId = env('DOC_STORAGE_APP_ID');
        $clientSecret = env('DOC_STORAGE_CLIENT_SECRET');

        return Http::withHeaders([
            'app_id' => $appId,
            'client_secret' => $clientSecret,
        ])->delete($baseUrl . "/api/Documents/DeleteDocument", [
            'documentId' => $documentId
        ]);
    }
}
