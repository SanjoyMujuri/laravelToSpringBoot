<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('dbt_apy.family_members', function (Blueprint $table) {
            $table->boolean('has_physical_disability')->default(false);
            $table->string('physical_disability_certificate_no')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('dbt_apy.family_members', function (Blueprint $table) {
            $table->dropColumn(['has_physical_disability', 'physical_disability_certificate_no']);
        });
    }
};
