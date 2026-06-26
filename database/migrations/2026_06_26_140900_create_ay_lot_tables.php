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
        Schema::create('dbt_apy.ay_lot_master', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('lot_no', 100)->unique()->nullable();
            $table->unsignedTinyInteger('lot_month')->nullable();
            $table->unsignedInteger('lot_year')->nullable();
            $table->unsignedTinyInteger('lot_status')->default(0); // 0 = Draft, 1 = Finalized/Verified, 2 = Approved, 3 = Rejected
            $table->string('lot_type', 50)->nullable();
            $table->unsignedInteger('ben_count')->default(0);
            $table->integer('dist_code')->nullable();
            $table->integer('local_body_code')->nullable();
            $table->integer('lgd_district_code')->nullable();
            $table->integer('lgd_block_mc_code')->nullable();
            $table->integer('lgd_gp_ward_code')->nullable();
            $table->boolean('is_archive')->default(false);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->index('lot_no');
            $table->index('lgd_district_code');
            $table->index('lgd_block_mc_code');
            $table->index('lgd_gp_ward_code');
        });

        Schema::create('dbt_apy.ay_lot_details', function (Blueprint $table) {
            $table->uuid('id')->primary(); // Using family_members uuid as PK
            $table->string('ben_id', 50)->nullable();
            $table->string('member_name', 255)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('gender', 10)->nullable();
            $table->string('aadhaar_no', 20)->nullable();
            $table->boolean('applying_for_annapurna_bhandar')->default(false);
            $table->uuid('family_id')->nullable();
            $table->integer('created_by_dist_code')->nullable();
            $table->integer('created_by_local_body_code')->nullable();
            $table->integer('lgd_district_code')->nullable();
            $table->integer('lgd_block_mc_code')->nullable();
            $table->integer('lgd_gp_ward_code')->nullable();
            $table->string('name_as_per_aadhaar', 255)->nullable();
            $table->string('gender_as_per_aadhaar', 10)->nullable();
            $table->date('date_of_birth_as_per_aadhaar')->nullable();
            $table->integer('next_level_role_id')->nullable();
            $table->string('lot_no', 100)->nullable();
            $table->boolean('rejected_for_payment')->default(false);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            $table->index('lot_no');
            $table->index('lgd_district_code');
            $table->index('lgd_block_mc_code');
            $table->index('lgd_gp_ward_code');
            $table->index('rejected_for_payment');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dbt_apy.ay_lot_details');
        Schema::dropIfExists('dbt_apy.ay_lot_master');
    }
};
