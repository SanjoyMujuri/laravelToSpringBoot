<?php
$path = 'd:/Projects/Annapurna Bhandar/annapura-yojana-application-processing/app/Http/Controllers/AnnapurnaYojanaVerificationController.php';
$content = file_get_contents($path);

// Remove the validator rules
$content = preg_replace('/^\s*\'lgd_district_code\'\s*=>\s*\'(nullable|required)\|string\',\r?\n/m', '', $content);

// Remove the input assignment
$content = preg_replace('/^\s*\$lgdDistrictCode\s*=\s*\$request->input\(\'lgd_district_code\'\);\r?\n/m', '', $content);

file_put_contents($path, $content);
echo "Done.";
