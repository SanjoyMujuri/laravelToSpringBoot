<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Auth;

class ExportHelper
{
    /**
     * Generate the audit string for sheet headings.
     */
    public static function getDownloadAuditMetadata(): string
    {
        $user = Auth::user();
        $userName = $user ? $user->name : 'N/A';
        $userEmail = $user ? $user->email : '';
        $userMobile = $user ? $user->mobile_no : '';
        
        $downloadedBy = $userName;
        if ($userEmail || $userMobile) {
            $downloadedBy .= ' (' . implode('/', array_filter([$userEmail, $userMobile])) . ')';
        }
        
        return 'Downloaded By: ' . $downloadedBy . ' | Downloaded At: ' . date('d-M-Y h:i:s A');
    }

    /**
     * Generate Excel document properties array for Windows file details.
     */
    public static function getExcelProperties(string $title = 'Report'): array
    {
        $user = Auth::user();
        $userName = $user ? $user->name : 'System';
        $userEmail = $user ? $user->email : '';
        $userMobile = $user ? $user->mobile_no : '';
        
        $downloadedBy = $userName;
        if ($userEmail || $userMobile) {
            $downloadedBy .= ' (' . implode('/', array_filter([$userEmail, $userMobile])) . ')';
        }

        return [
            'creator'        => 'Annapurna Yojana App',
            'lastModifiedBy' => $userName,
            'title'          => $title,
            'subject'        => $title . ' Export',
            'description'    => 'Downloaded by ' . $downloadedBy . ' at ' . date('d-M-Y h:i:s A'),
            'keywords'       => 'annapurna,report,export',
            'category'       => 'Report',
            'company'        => 'Annapurna Yojana Department',
        ];
    }
}
