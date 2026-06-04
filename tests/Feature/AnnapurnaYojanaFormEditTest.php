<?php

namespace Tests\Feature;

use App\Facades\ZoneDB;
use App\Livewire\AnnapurnaYojanaFormEdit;
use Illuminate\Database\Events\ConnectionEstablished;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use Tests\TestCase;

class AnnapurnaYojanaFormEditTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        ZoneDB::shouldReceive('getWriteConnection')
            ->zeroOrMoreTimes()
            ->andReturn('pgsql_annapurna');

        ZoneDB::shouldReceive('getReadConnection')
            ->zeroOrMoreTimes()
            ->andReturn('pgsql_annapurna');

        session(['lgd_session' => [
            'district_id' => Crypt::encryptString('312'),
            'block_id' => Crypt::encryptString('2726'),
        ]]);

        Event::listen(ConnectionEstablished::class, function (ConnectionEstablished $event) {
            if ($event->connectionName === 'pgsql_annapurna') {
                $event->connection->statement("ATTACH DATABASE ':memory:' AS dbt_apy");
                $event->connection->statement('
                    CREATE TABLE IF NOT EXISTS dbt_apy.families (
                        id INTEGER PRIMARY KEY AUTOINCREMENT,
                        tmp_application_id VARCHAR,
                        total_family_members INTEGER,
                        lifting_monthly_ration BOOLEAN,
                        is_agreed BOOLEAN,
                        application_status VARCHAR,
                        lgd_district_code INTEGER,
                        lgd_block_mc_code INTEGER,
                        lgd_gp_ward_code INTEGER,
                        address TEXT,
                        has_digital_ration_card BOOLEAN,
                        ration_card_household_id VARCHAR,
                        no_of_illiterate_adults INTEGER,
                        no_of_literate_adults INTEGER,
                        total_annual_family_income INTEGER,
                        area_type VARCHAR,
                        ulb INTEGER,
                        next_level_role_id INTEGER,
                        updated_at TIMESTAMP,
                        created_at TIMESTAMP,
                        created_by_dist_code INTEGER,
                        created_by_local_body_code INTEGER
                    )
                ');
                $event->connection->statement('
                    CREATE TABLE IF NOT EXISTS dbt_apy.family_members (
                        id INTEGER PRIMARY KEY AUTOINCREMENT,
                        family_id INTEGER,
                        is_hof BOOLEAN,
                        member_name VARCHAR,
                        aadhaar_no VARCHAR,
                        mobile_no VARCHAR,
                        date_of_birth VARCHAR,
                        gender VARCHAR,
                        digital_ration_card_no VARCHAR,
                        digital_ration_card_type VARCHAR,
                        has_digital_ration_card BOOLEAN,
                        lifting_monthly_ration BOOLEAN,
                        social_category VARCHAR,
                        bank_name VARCHAR,
                        bank_account_no VARCHAR,
                        ifsc_code VARCHAR,
                        epic_no VARCHAR,
                        assembly_constituency_no VARCHAR,
                        part_no VARCHAR,
                        caa_application_status VARCHAR,
                        caa_application_no VARCHAR,
                        caa_certificate_no VARCHAR,
                        sir2026tribunal_status VARCHAR,
                        sir2026case_details VARCHAR,
                        has_four_wheeler BOOLEAN,
                        vehicle_count INTEGER,
                        vehicle_registration_no VARCHAR,
                        vehicle_model VARCHAR,
                        has_health_insurance BOOLEAN,
                        insurance_no VARCHAR,
                        health_insurance_type VARCHAR,
                        health_insurance_sum_assured NUMERIC,
                        health_insurance_annual_premium NUMERIC,
                        literacy_status VARCHAR,
                        highest_educational_qualifications VARCHAR,
                        pays_income_or_professional_tax BOOLEAN,
                        pan_no VARCHAR,
                        pan_name VARCHAR,
                        holds_constitutional_post BOOLEAN,
                        constitutional_post_member_no VARCHAR,
                        is_registered_gst BOOLEAN,
                        gstin VARCHAR,
                        is_child BOOLEAN,
                        is_govt_pensioner BOOLEAN,
                        govt_pensioner_member_no VARCHAR,
                        relation_with_head_of_family VARCHAR,
                        applying_for_annapurna_bhandar BOOLEAN,
                        has_pan_card BOOLEAN,
                        has_three_pucca_rooms BOOLEAN,
                        owns_land BOOLEAN,
                        landholding_size_decimals NUMERIC,
                        lgd_district_code INTEGER,
                        lgd_block_mc_code INTEGER,
                        lgd_gp_ward_code INTEGER,
                        school_grade VARCHAR,
                        school_name VARCHAR,
                        school_type VARCHAR,
                        school_type_other VARCHAR,
                        vaccination_card_id VARCHAR,
                        vaccination_status VARCHAR,
                        vaccination_skip_reason_or_date VARCHAR,
                        is_deleted INTEGER DEFAULT 0,
                        deleted_at TIMESTAMP,
                        created_by_dist_code INTEGER,
                        created_by_local_body_code INTEGER
                    )
                ');
                $event->connection->statement('
                    CREATE TABLE IF NOT EXISTS dbt_apy.member_employment_natures (
                        id INTEGER PRIMARY KEY AUTOINCREMENT,
                        family_member_id INTEGER,
                        government_sector BOOLEAN,
                        private_sector BOOLEAN,
                        formal_self_employed BOOLEAN,
                        part_time BOOLEAN,
                        informal_self_employed BOOLEAN,
                        migrant_labourer BOOLEAN,
                        unemployed BOOLEAN,
                        others BOOLEAN,
                        is_deleted INTEGER DEFAULT 0
                    )
                ');
                $event->connection->statement('
                    CREATE TABLE IF NOT EXISTS dbt_apy.member_govt_schemes (
                        id INTEGER PRIMARY KEY AUTOINCREMENT,
                        family_member_id INTEGER,
                        scheme_name VARCHAR,
                        opt_out BOOLEAN,
                        is_deleted INTEGER DEFAULT 0
                    )
                ');
                $event->connection->statement('
                    CREATE TABLE IF NOT EXISTS dbt_apy.member_other_ids (
                        id INTEGER PRIMARY KEY AUTOINCREMENT,
                        family_member_id INTEGER,
                        id_type VARCHAR,
                        id_no VARCHAR,
                        issue_date VARCHAR,
                        issuing_authority VARCHAR,
                        lgd_district_code INTEGER,
                        is_deleted INTEGER DEFAULT 0,
                        deleted_at TIMESTAMP
                    )
                ');
                $event->connection->statement('
                    CREATE TABLE IF NOT EXISTS dbt_apy.family_member_documents (
                        id INTEGER PRIMARY KEY AUTOINCREMENT,
                        family_member_id INTEGER,
                        doc_type_id VARCHAR,
                        response_id VARCHAR,
                        is_deleted INTEGER DEFAULT 0
                    )
                ');
            }
        });

        Config::set('database.connections.pgsql_annapurna', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);

        session(['lgd_session' => ['district_id' => Crypt::encryptString('1')]]);

        Config::set('zone_database.zones.zone1.zone_write', 'pgsql_annapurna');
        Config::set('zone_database.zones.zone1.zone_read', 'pgsql_annapurna');
        Config::set('zone_database.zones.zone2.zone_write', 'pgsql_annapurna');
        Config::set('zone_database.zones.zone2.zone_read', 'pgsql_annapurna');
    }

    private function getValidBaseData(): array
    {
        return [
            'hof_name' => 'John Doe',
            'hof_dob' => '1985-05-15',
            'hof_gender' => 'M',
            'contact_no' => '9876543210',
            'category' => 'UR',
            'district_id' => '1',
            'rural_urban' => '2',
            'blockurban' => '1',
            'gpward' => '1',
            'village_town' => 'Sample Village',
            'police_station' => 'Sample PS',
            'post_office' => 'Sample PO',
            'pincode' => '700001',
            'hof_aadhaar' => '100000000004', // Valid Verhoeff
            'hof_bank_name' => 'State Bank of India',
            'hof_acc_no' => '1234567890',
            'hof_ifsc' => 'SBIN0001234',
        ];
    }

    /** @test */
    public function test_edit_mode_validation_allows_name_correction()
    {
        // 1. Setup draft application in database
        $familyId = DB::connection('pgsql_annapurna')->table('dbt_apy.families')->insertGetId([
            'tmp_application_id' => 'test-app-id',
            'total_family_members' => 1,
            'application_status' => 'DRAFT',
            'lgd_district_code' => 1,
            'area_type' => 'RURAL',
            'is_agreed' => true,
        ]);

        DB::connection('pgsql_annapurna')->table('dbt_apy.family_members')->insert([
            'family_id' => $familyId,
            'is_hof' => true,
            'member_name' => 'John D', // Typo in database
            'aadhaar_no' => '100000000004',
            'mobile_no' => '9876543210',
            'date_of_birth' => '1985-05-15',
            'gender' => 'M',
            'social_category' => 'UR',
            'bank_name' => 'State Bank of India',
            'bank_account_no' => '1234567890',
            'ifsc_code' => 'SBIN0001234',
            'is_deleted' => 0,
            'lgd_district_code' => 1,
        ]);

        // 2. Set request query app_id param (encrypted)
        request()->query->set('app_id', Crypt::encryptString('test-app-id'));

        // 3. Test Livewire component of Edit mode
        Livewire::test(AnnapurnaYojanaFormEdit::class)
            ->set('uploadedDocuments.1050_hof', 'doc.pdf')
            ->set('uploadedDocuments.104_hof', 'doc.pdf')
            // Set the name to corrected name "John Doe" (different from 'John D' in DB)
            ->set('formData.hof_name', 'John Doe')
            ->call('validateSection', 'family_identity')
            // Validation should pass (no error on hof_name) because we are in edit mode
            // and we exclude the current family when verifying Aadhaar name match
            ->assertHasNoErrors(['formData.hof_name']);
    }
}
