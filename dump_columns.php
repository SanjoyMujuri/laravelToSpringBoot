<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$connName = 'pgsql_dbt'; // Check AnnapurnaYojanaForm.php for actual connection name
$connName = app(\App\Livewire\AnnapurnaYojanaForm::class)->conn ?? 'pgsql';

$columns = DB::connection($connName)->getSchemaBuilder()->getColumnListing('dbt_apy.family_members');

if (empty($columns)) {
    // maybe schema is part of table name? try without schema
    $columns = DB::connection($connName)->getSchemaBuilder()->getColumnListing('family_members');
}

echo "Columns in family_members:\n";
print_r($columns);
