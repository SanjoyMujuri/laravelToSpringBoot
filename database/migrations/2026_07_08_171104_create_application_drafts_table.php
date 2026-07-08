<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Ensure schema exists first
        DB::statement('CREATE SCHEMA IF NOT EXISTS drafts_application');

        Schema::create('drafts_application.application', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('family_id')->nullable()->index();
            $table->string('tmp_application_id', 36)->nullable()->index();
            $table->integer('lgd_district_code')->nullable()->index();
            $table->integer('lgd_block_mc_code')->nullable()->index();
            $table->integer('lgd_gp_ward_code')->nullable()->index();
            $table->integer('next_level_role_id')->default(0);
            $table->boolean('is_deleted')->default(false);
            $table->boolean('is_hof')->default(true);
            $table->boolean('is_final')->default(false);
            $table->jsonb('family_details')->nullable();
            $table->jsonb('family_member')->nullable();
            $table->jsonb('document_details')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('drafts_application.application');
    }
};
