<?php
// We can test this by running php on this script.
// Wait, we need to bootstrap Composer to use UploadedFile
require __DIR__ . '/../vendor/autoload.php';

use Illuminate\Http\UploadedFile;

$file = UploadedFile::fake()->image('signature.png', 200, 100);
echo "Initial size: " . ($file->getSize() / 1024) . " KB\n";

// Append 15 KB of extra bytes
file_put_contents($file->getPathname(), str_repeat('0', 15 * 1024), FILE_APPEND);
// Clear stat cache to update size
clearstatcache(true, $file->getPathname());

echo "New size: " . ($file->getSize() / 1024) . " KB\n";

// Check if it still passes image dimensions check
$size = getimagesize($file->getPathname());
echo "Dimensions: " . ($size ? "{$size[0]}x{$size[1]}" : "INVALID") . "\n";
