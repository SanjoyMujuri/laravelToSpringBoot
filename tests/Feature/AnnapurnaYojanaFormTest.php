<?php

namespace Tests\Feature;

use App\Facades\ZoneDB;
use App\Livewire\AnnapurnaYojanaForm;
use Illuminate\Database\Events\ConnectionEstablished;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use Tests\TestCase;

class AnnapurnaYojanaFormTest extends TestCase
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

        $dbPath = storage_path('database_test.sqlite');
        if (file_exists($dbPath)) {
            @unlink($dbPath);
        }

        // Listen for database connections and automatically attach the schema
        Event::listen(ConnectionEstablished::class, function (ConnectionEstablished $event) use ($dbPath) {
            if ($event->connectionName === 'pgsql_annapurna') {
                $event->connection->statement("ATTACH DATABASE '{$dbPath}' AS dbt_apy");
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
                        app_serial VARCHAR,
                        updated_at TIMESTAMP,
                        created_at TIMESTAMP,
                        created_by_dist_code INTEGER,
                        created_by_local_body_code INTEGER,
                        created_by INTEGER,
                        updated_by INTEGER,
                        ip_address VARCHAR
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
                        religion VARCHAR,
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
                        created_at TIMESTAMP,
                        updated_at TIMESTAMP,
                        application_status VARCHAR,
                        next_level_role_id INTEGER,
                        created_by_dist_code INTEGER,
                        created_by_local_body_code INTEGER,
                        created_by INTEGER,
                        updated_by INTEGER,
                        ip_address VARCHAR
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
                        is_deleted INTEGER DEFAULT 0,
                        lgd_district_code INTEGER,
                        created_by INTEGER,
                        updated_by INTEGER,
                        created_at TIMESTAMP,
                        updated_at TIMESTAMP
                    )
                ');
            }
        });

        // Set up pgsql_annapurna connection config to use SQLite in-memory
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
    public function test_hof_aadhaar_validation()
    {
        // 1. Starts with zero -> should fail
        Livewire::test(AnnapurnaYojanaForm::class)
            ->fill(['formData' => array_merge($this->getValidBaseData(), ['hof_aadhaar' => '012345678901'])])
            ->set('uploadedDocuments.1050_hof', 'doc.pdf')
            ->set('uploadedDocuments.104_hof', 'doc.pdf')
            ->call('validateSection', 'family_identity')
            ->assertHasErrors(['formData.hof_aadhaar']);

        // 2. Invalid length -> should fail
        Livewire::test(AnnapurnaYojanaForm::class)
            ->fill(['formData' => array_merge($this->getValidBaseData(), ['hof_aadhaar' => '1234567890'])])
            ->set('uploadedDocuments.1050_hof', 'doc.pdf')
            ->set('uploadedDocuments.104_hof', 'doc.pdf')
            ->call('validateSection', 'family_identity')
            ->assertHasErrors(['formData.hof_aadhaar']);

        // 3. Invalid Verhoeff checksum -> should fail
        Livewire::test(AnnapurnaYojanaForm::class)
            ->fill(['formData' => array_merge($this->getValidBaseData(), ['hof_aadhaar' => '123456789012'])])
            ->set('uploadedDocuments.1050_hof', 'doc.pdf')
            ->set('uploadedDocuments.104_hof', 'doc.pdf')
            ->call('validateSection', 'family_identity')
            ->assertHasErrors(['formData.hof_aadhaar']);

        // 4. Valid Verhoeff checksum -> should pass
        Livewire::test(AnnapurnaYojanaForm::class)
            ->fill(['formData' => array_merge($this->getValidBaseData(), ['hof_aadhaar' => '100000000004'])])
            ->set('uploadedDocuments.1050_hof', 'doc.pdf')
            ->set('uploadedDocuments.104_hof', 'doc.pdf')
            ->call('validateSection', 'family_identity')
            ->assertHasNoErrors(['formData.hof_aadhaar']);
    }

    /** @test */
    public function test_hof_name_validation()
    {
        // 1. Less than 2 chars -> should fail
        Livewire::test(AnnapurnaYojanaForm::class)
            ->fill(['formData' => array_merge($this->getValidBaseData(), ['hof_name' => 'A'])])
            ->set('uploadedDocuments.1050_hof', 'doc.pdf')
            ->set('uploadedDocuments.104_hof', 'doc.pdf')
            ->call('validateSection', 'family_identity')
            ->assertHasErrors(['formData.hof_name']);

        // 2. Contains invalid characters -> should fail
        Livewire::test(AnnapurnaYojanaForm::class)
            ->fill(['formData' => array_merge($this->getValidBaseData(), ['hof_name' => 'John@Doe'])])
            ->set('uploadedDocuments.1050_hof', 'doc.pdf')
            ->set('uploadedDocuments.104_hof', 'doc.pdf')
            ->call('validateSection', 'family_identity')
            ->assertHasErrors(['formData.hof_name']);

        // 3. Contains spaces, dots, hyphens -> should pass
        Livewire::test(AnnapurnaYojanaForm::class)
            ->fill(['formData' => array_merge($this->getValidBaseData(), ['hof_name' => 'J. H-Doe'])])
            ->set('uploadedDocuments.1050_hof', 'doc.pdf')
            ->set('uploadedDocuments.104_hof', 'doc.pdf')
            ->call('validateSection', 'family_identity')
            ->assertHasNoErrors(['formData.hof_name']);
    }

    /** @test */
    public function test_hof_dob_validation()
    {
        // 1. Future date -> should fail
        Livewire::test(AnnapurnaYojanaForm::class)
            ->fill(['formData' => array_merge($this->getValidBaseData(), ['hof_dob' => date('Y-m-d', strtotime('+1 day'))])])
            ->set('uploadedDocuments.1050_hof', 'doc.pdf')
            ->set('uploadedDocuments.104_hof', 'doc.pdf')
            ->call('validateSection', 'family_identity')
            ->assertHasErrors(['formData.hof_dob']);

        // 2. Under 18 -> should fail
        Livewire::test(AnnapurnaYojanaForm::class)
            ->fill(['formData' => array_merge($this->getValidBaseData(), ['hof_dob' => date('Y-m-d', strtotime('-17 years'))])])
            ->set('uploadedDocuments.1050_hof', 'doc.pdf')
            ->set('uploadedDocuments.104_hof', 'doc.pdf')
            ->call('validateSection', 'family_identity')
            ->assertHasErrors(['formData.hof_dob']);

        // 3. 18 or older -> should pass
        Livewire::test(AnnapurnaYojanaForm::class)
            ->fill(['formData' => array_merge($this->getValidBaseData(), ['hof_dob' => date('Y-m-d', strtotime('-18 years'))])])
            ->set('uploadedDocuments.1050_hof', 'doc.pdf')
            ->set('uploadedDocuments.104_hof', 'doc.pdf')
            ->call('validateSection', 'family_identity')
            ->assertHasNoErrors(['formData.hof_dob']);
    }

    /** @test */
    public function test_hof_gender_validation()
    {
        // 1. Invalid gender input (e.g. Male/Other string values which are no longer keys) -> should fail
        Livewire::test(AnnapurnaYojanaForm::class)
            ->fill(['formData' => array_merge($this->getValidBaseData(), ['hof_gender' => 'Male'])])
            ->set('uploadedDocuments.1050_hof', 'doc.pdf')
            ->set('uploadedDocuments.104_hof', 'doc.pdf')
            ->call('validateSection', 'family_identity')
            ->assertHasErrors(['formData.hof_gender']);

        // 2. Valid gender input (M, F, Others) -> should pass
        Livewire::test(AnnapurnaYojanaForm::class)
            ->fill(['formData' => array_merge($this->getValidBaseData(), ['hof_gender' => 'M'])])
            ->set('uploadedDocuments.1050_hof', 'doc.pdf')
            ->set('uploadedDocuments.104_hof', 'doc.pdf')
            ->call('validateSection', 'family_identity')
            ->assertHasNoErrors(['formData.hof_gender']);

        Livewire::test(AnnapurnaYojanaForm::class)
            ->fill(['formData' => array_merge($this->getValidBaseData(), ['hof_gender' => 'F'])])
            ->set('uploadedDocuments.1050_hof', 'doc.pdf')
            ->set('uploadedDocuments.104_hof', 'doc.pdf')
            ->call('validateSection', 'family_identity')
            ->assertHasNoErrors(['formData.hof_gender']);

        Livewire::test(AnnapurnaYojanaForm::class)
            ->fill(['formData' => array_merge($this->getValidBaseData(), ['hof_gender' => 'Others'])])
            ->set('uploadedDocuments.1050_hof', 'doc.pdf')
            ->set('uploadedDocuments.104_hof', 'doc.pdf')
            ->call('validateSection', 'family_identity')
            ->assertHasNoErrors(['formData.hof_gender']);
    }

    /** @test */
    public function test_hof_applying_for_ay_validation()
    {
        // HOF is eligible female (age 41) but hof_applying_for_ay is empty -> should fail
        Livewire::test(AnnapurnaYojanaForm::class)
            ->fill(['formData' => array_merge($this->getValidBaseData(), [
                'hof_gender' => 'F',
                'hof_applying_for_ay' => '',
            ])])
            ->set('uploadedDocuments.1050_hof', 'doc.pdf')
            ->set('uploadedDocuments.104_hof', 'doc.pdf')
            ->call('validateSection', 'family_identity')
            ->assertHasErrors(['formData.hof_applying_for_ay']);

        // HOF is eligible female and selects Yes -> should pass
        Livewire::test(AnnapurnaYojanaForm::class)
            ->fill(['formData' => array_merge($this->getValidBaseData(), [
                'hof_gender' => 'F',
                'hof_applying_for_ay' => 'Yes',
            ])])
            ->set('uploadedDocuments.1050_hof', 'doc.pdf')
            ->set('uploadedDocuments.104_hof', 'doc.pdf')
            ->call('validateSection', 'family_identity')
            ->assertHasNoErrors(['formData.hof_applying_for_ay']);
    }

    /** @test */
    public function test_contact_number_validation()
    {
        // 1. Starts with 5 -> should fail
        Livewire::test(AnnapurnaYojanaForm::class)
            ->fill(['formData' => array_merge($this->getValidBaseData(), ['contact_no' => '5876543210'])])
            ->set('uploadedDocuments.1050_hof', 'doc.pdf')
            ->set('uploadedDocuments.104_hof', 'doc.pdf')
            ->call('validateSection', 'family_identity')
            ->assertHasErrors(['formData.contact_no']);

        // 2. Invalid length -> should fail
        Livewire::test(AnnapurnaYojanaForm::class)
            ->fill(['formData' => array_merge($this->getValidBaseData(), ['contact_no' => '987654321'])])
            ->set('uploadedDocuments.1050_hof', 'doc.pdf')
            ->set('uploadedDocuments.104_hof', 'doc.pdf')
            ->call('validateSection', 'family_identity')
            ->assertHasErrors(['formData.contact_no']);

        // 3. Valid starts with 6-9, 10 digits -> should pass
        Livewire::test(AnnapurnaYojanaForm::class)
            ->fill(['formData' => array_merge($this->getValidBaseData(), ['contact_no' => '6876543210'])])
            ->set('uploadedDocuments.1050_hof', 'doc.pdf')
            ->set('uploadedDocuments.104_hof', 'doc.pdf')
            ->call('validateSection', 'family_identity')
            ->assertHasNoErrors(['formData.contact_no']);
    }

    /** @test */
    /*
    public function test_bank_details_validation()
    {
        // 1. Invalid Bank name characters -> should fail
        Livewire::test(AnnapurnaYojanaForm::class)
            ->fill(['formData' => array_merge($this->getValidBaseData(), ['hof_bank_name' => 'SBI @ Branch'])])
            ->set('uploadedDocuments.1050_hof', 'doc.pdf')
            ->set('uploadedDocuments.104_hof', 'doc.pdf')
            ->call('validateSection', 'family_identity')
            ->assertHasErrors(['formData.hof_bank_name']);

        // 2. Account number too short -> should fail
        Livewire::test(AnnapurnaYojanaForm::class)
            ->fill(['formData' => array_merge($this->getValidBaseData(), ['hof_acc_no' => '12345678'])])
            ->set('uploadedDocuments.1050_hof', 'doc.pdf')
            ->set('uploadedDocuments.104_hof', 'doc.pdf')
            ->call('validateSection', 'family_identity')
            ->assertHasErrors(['formData.hof_acc_no']);

        // 3. Invalid IFSC format -> should fail
        Livewire::test(AnnapurnaYojanaForm::class)
            ->fill(['formData' => array_merge($this->getValidBaseData(), ['hof_ifsc' => 'SBIN1123456'])]) // fifth char not 0
            ->set('uploadedDocuments.1050_hof', 'doc.pdf')
            ->set('uploadedDocuments.104_hof', 'doc.pdf')
            ->call('validateSection', 'family_identity')
            ->assertHasErrors(['formData.hof_ifsc']);

        // 4. Valid IFSC format -> should pass
        Livewire::test(AnnapurnaYojanaForm::class)
            ->fill(['formData' => array_merge($this->getValidBaseData(), ['hof_ifsc' => 'SBIN0001234'])])
            ->set('uploadedDocuments.1050_hof', 'doc.pdf')
            ->set('uploadedDocuments.104_hof', 'doc.pdf')
            ->call('validateSection', 'family_identity')
            ->assertHasNoErrors(['formData.hof_ifsc']);
    }
    */

    /** @test */
    public function test_global_uniqueness()
    {
        // Insert a record into database to simulate duplicate Aadhaar, PAN, Bank Account
        DB::connection('pgsql_annapurna')->table('dbt_apy.family_members')->insert([
            'aadhaar_no' => '100000000004',
            'pan_no' => 'ABCDE1234F',
            'bank_account_no' => '987654321012',
            'digital_ration_card_no' => '1234567890',
            'member_name' => 'Duplicate Name',
            'family_id' => 999,
            'is_deleted' => 0,
        ]);

        // 1. Aadhaar global duplicate -> should fail (commented out as cURL global check is disabled)
        /*
        Livewire::test(AnnapurnaYojanaForm::class)
            ->fill(['formData' => array_merge($this->getValidBaseData(), ['hof_aadhaar' => '100000000004'])])
            ->set('uploadedDocuments.1050_hof', 'doc.pdf')
            ->set('uploadedDocuments.104_hof', 'doc.pdf')
            ->call('validateSection', 'family_identity')
            ->assertHasErrors(['formData.hof_aadhaar']);
        */

        // 2. Bank account global duplicate -> should fail
        /*
        Livewire::test(AnnapurnaYojanaForm::class)
            ->fill(['formData' => array_merge($this->getValidBaseData(), ['hof_acc_no' => '987654321012'])])
            ->set('uploadedDocuments.1050_hof', 'doc.pdf')
            ->set('uploadedDocuments.104_hof', 'doc.pdf')
            ->call('validateSection', 'family_identity')
            ->assertHasErrors(['formData.hof_acc_no']);
        */

        // 3. Aadhaar name mismatch -> should fail
        Livewire::test(AnnapurnaYojanaForm::class)
            ->fill(['formData' => array_merge($this->getValidBaseData(), [
                'hof_aadhaar' => '100000000004',
                'hof_name' => 'Different Name', // DB has 'Duplicate Name'
            ])])
            ->set('uploadedDocuments.1050_hof', 'doc.pdf')
            ->set('uploadedDocuments.104_hof', 'doc.pdf')
            ->call('validateSection', 'family_identity')
            ->assertHasErrors(['formData.hof_name']);
    }

    /** @test */
    public function test_member_validation()
    {
        // 1. Adult member under 18 -> should fail
        Livewire::test(AnnapurnaYojanaForm::class)
            ->set('activeMemberIndex', 1)
            ->set('formData.hof_dob', '1985-01-01')
            ->set('members', [
                [
                    'member_type' => 'adult',
                    'name' => 'Member Name',
                    'dob' => date('Y-m-d', strtotime('-17 years')),
                    'gender' => 'Female',
                    'relation' => 'Spouse',
                    'aadhaar' => '100000000015', // Valid Verhoeff
                ],
            ])
            ->call('validateSection', 'family_identity')
            ->assertHasErrors(['members.0.dob']);

        // 2. Child member older than 18 -> should fail
        Livewire::test(AnnapurnaYojanaForm::class)
            ->set('activeMemberIndex', 1)
            ->set('formData.hof_dob', '1985-01-01')
            ->set('members', [
                [
                    'member_type' => 'child',
                    'name' => 'Member Name',
                    'dob' => date('Y-m-d', strtotime('-18 years - 1 day')),
                    'gender' => 'Female',
                    'relation' => 'Daughter',
                    'aadhaar' => '100000000015',
                ],
            ])
            ->call('validateSection', 'family_identity')
            ->assertHasErrors(['members.0.dob']);

        // 2b. Child member exactly 18 -> should pass
        Livewire::test(AnnapurnaYojanaForm::class)
            ->set('activeMemberIndex', 1)
            ->set('formData.hof_dob', '1985-01-01')
            ->set('members', [
                [
                    'member_type' => 'child',
                    'name' => 'Member Name',
                    'dob' => date('Y-m-d', strtotime('-18 years')),
                    'gender' => 'Female',
                    'relation' => 'Daughter',
                    'aadhaar' => '100000000015',
                ],
            ])
            ->call('validateSection', 'family_identity')
            ->assertHasNoErrors(['members.0.dob']);

        // 3. Mother age less than or equal to HOF age -> should fail
        Livewire::test(AnnapurnaYojanaForm::class)
            ->set('activeMemberIndex', 1)
            ->set('formData.hof_dob', '1980-01-01')
            ->set('members', [
                [
                    'member_type' => 'adult',
                    'name' => 'Mother Name',
                    'dob' => '1985-01-01',
                    'gender' => 'Female',
                    'relation' => 'Mother',
                    'aadhaar' => '100000000015',
                ],
            ])
            ->call('validateSection', 'family_identity')
            ->assertHasErrors(['members.0.dob']);

        // 4. Son age greater than or equal to HOF age -> should fail
        Livewire::test(AnnapurnaYojanaForm::class)
            ->set('activeMemberIndex', 1)
            ->set('formData.hof_dob', '1980-01-01')
            ->set('members', [
                [
                    'member_type' => 'adult',
                    'name' => 'Son Name',
                    'dob' => '1975-01-01',
                    'gender' => 'Male',
                    'relation' => 'Son',
                    'aadhaar' => '100000000015',
                ],
            ])
            ->call('validateSection', 'family_identity')
            ->assertHasErrors(['members.0.dob']);

        // 5. Member is eligible female (age 41) but applying_for_ay is empty -> should fail
        Livewire::test(AnnapurnaYojanaForm::class)
            ->set('activeMemberIndex', 1)
            ->set('formData.hof_dob', '1980-01-01')
            ->set('members', [
                [
                    'member_type' => 'adult',
                    'name' => 'Spouse Name',
                    'dob' => '1985-01-01',
                    'gender' => 'Female',
                    'relation' => 'Spouse',
                    'aadhaar' => '100000000015',
                    'applying_for_ay' => '',
                ],
            ])
            ->call('validateSection', 'family_identity')
            ->assertHasErrors(['members.0.applying_for_ay']);
    }

    /** @test */
    public function test_assets_validation()
    {
        // 1. If owns land, land_size_decimals is required and must match regex
        Livewire::test(AnnapurnaYojanaForm::class)
            ->set('formData.owns_land', 'Yes')
            ->set('formData.land_size_decimals', 'abc')
            ->call('validateSection', 'assets')
            ->assertHasErrors(['formData.land_size_decimals']);

        // 2. If owns 4-wheeler, vehicle model and number are validated
        Livewire::test(AnnapurnaYojanaForm::class)
            ->set('formData.owns_4_wheeler', 'Yes')
            ->set('formData.num_vehicles', 1)
            ->set('formData.vehicles', [
                ['reg_no' => 'INVALID_REG_NO', 'model' => 'Model'],
            ])
            ->call('validateSection', 'assets')
            ->assertHasErrors(['formData.vehicles.0.reg_no']);

        // 3. Health insurance sum assured must be greater than premium
        /*
        Livewire::test(AnnapurnaYojanaForm::class)
            ->set('formData.has_health_insurance', 'Yes')
            ->set('formData.health_insurance_type', 'Private')
            ->set('formData.health_insurance_premium', '5000')
            ->set('formData.health_insurance_sum_assured', '4000')
            ->call('validateSection', 'assets')
            ->assertHasErrors(['formData.health_insurance_sum_assured']);
        */
    }

    /** @test */
    public function test_income_profession_validation()
    {
        // 1. If has PAN, PAN number is validated
        Livewire::test(AnnapurnaYojanaForm::class)
            ->set('formData.has_pan_card', 'Yes')
            ->set('formData.hof_pan_name', 'John Doe')
            ->set('formData.hof_pan_no', 'INVALIDPAN')
            ->call('validateSection', 'income_profession')
            ->assertHasErrors(['formData.hof_pan_no']);

        // 2. GSTIN validation
        Livewire::test(AnnapurnaYojanaForm::class)
            ->set('formData.has_gst_reg', 'Yes')
            ->set('formData.gstin', 'INVALIDGST')
            ->call('validateSection', 'income_profession')
            ->assertHasErrors(['formData.gstin']);

        // 3. Literate + Illiterate adults count must match total adults (HOF + adult members)
        Livewire::test(AnnapurnaYojanaForm::class)
            ->set('formData.hof_literate_status', 'Diploma')
            ->set('formData.num_literate_adults', 1)
            ->set('formData.num_illiterate_adults', 1)
            ->call('validateSection', 'income_profession')
            ->assertHasErrors(['formData.num_literate_adults']);
    }

    /** @test */
    public function test_signature_upload_validation()
    {
        // 1. Signature upload with invalid dimensions (too large: 1270x540px) -> commented out as dimensions check is disabled
        // $largeFile = \Illuminate\Http\UploadedFile::fake()->image('signature_large.png', 1270, 540);
        // file_put_contents($largeFile->getPathname(), str_repeat('0', 15 * 1024), FILE_APPEND);
        // clearstatcache(true, $largeFile->getPathname());
        // Livewire::test(AnnapurnaYojanaForm::class)
        //     ->set('currentDocId', '115_hof')
        //     ->set('singleDocument', $largeFile)
        //     ->call('saveSingleDocument')
        //     ->assertHasErrors(['singleDocument']);

        // 2. Signature upload with invalid dimensions (too large: 1536x1024px) -> commented out as dimensions check is disabled
        // $hugeFile = \Illuminate\Http\UploadedFile::fake()->image('signature_huge.png', 1536, 1024);
        // file_put_contents($hugeFile->getPathname(), str_repeat('0', 15 * 1024), FILE_APPEND);
        // clearstatcache(true, $hugeFile->getPathname());
        // Livewire::test(AnnapurnaYojanaForm::class)
        //     ->set('currentDocId', '115_hof')
        //     ->set('singleDocument', $hugeFile)
        //     ->call('saveSingleDocument')
        //     ->assertHasErrors(['singleDocument']);

        // 3. Signature upload with invalid format (pdf) -> should fail
        $pdfFile = UploadedFile::fake()->create('signature.pdf', 50); // 50 KB
        Livewire::test(AnnapurnaYojanaForm::class)
            ->set('currentDocId', '115_hof')
            ->set('singleDocument', $pdfFile)
            ->call('saveSingleDocument')
            ->assertHasErrors(['singleDocument']);

        // 4. Signature upload with valid dimensions (200x100px) and format -> should pass
        $validFile = UploadedFile::fake()->image('signature_valid.png', 200, 100);
        file_put_contents($validFile->getPathname(), str_repeat('0', 15 * 1024), FILE_APPEND);
        clearstatcache(true, $validFile->getPathname());

        Livewire::test(AnnapurnaYojanaForm::class)
            ->set('currentDocId', '115_hof')
            ->set('singleDocument', $validFile)
            ->call('saveSingleDocument')
            ->assertHasNoErrors(['singleDocument']);
    }

    /** @test */
    public function test_save_method_submits_successfully()
    {
        // 1. Setup draft application in database
        $familyId = DB::connection('pgsql_annapurna')->table('dbt_apy.families')->insertGetId([
            'tmp_application_id' => 'test-save-app-uuid',
            'total_family_members' => 1,
            'application_status' => 'DRAFT',
            'lgd_district_code' => 1,
            'area_type' => 'RURAL',
            'is_agreed' => false,
            'next_level_role_id' => 0,
        ]);

        DB::connection('pgsql_annapurna')->table('dbt_apy.family_members')->insert([
            'family_id' => $familyId,
            'is_hof' => true,
            'member_name' => 'John Doe',
            'aadhaar_no' => '100000000004',
            'mobile_no' => '9876543210',
            'date_of_birth' => '1985-05-15',
            'gender' => 'M',
            'social_category' => 'UR',
            'religion' => 'Hinduism',
            'bank_name' => 'State Bank of India',
            'bank_account_no' => '1234567890',
            'ifsc_code' => 'SBIN0001234',
            'is_deleted' => 0,
            'lgd_district_code' => 1,
            'application_status' => 'DRAFT',
            'next_level_role_id' => 0,
        ]);

        $fullData = array_merge($this->getValidBaseData(), [
            'has_digital_ration_card' => 'No',
            'has_pan_card' => 'No',
            'has_pucca_rooms' => 'No',
            'owns_land' => 'No',
            'owns_4_wheeler' => 'No',
            'has_health_insurance' => 'No',
            'total_annual_income' => 50000,
            'pays_tax' => 'No',
            'has_constitutional_post' => 'No',
            'has_gst_reg' => 'No',
            'has_pensioner' => 'No',
            'hof_literate_status' => 'Illiterate',
            'hof_caa_applied' => 'No',
            'hof_sir_tribunal_pending' => 'No',
            'hof_physical_disability' => 'No',
            'religion' => 'Hinduism',
            'hof_has_dbt_benefits' => 'No',
            'agree_consent' => true,
            'hof_epic_no' => 'ABC1234567',
            'hof_assembly_constituency' => '1',
            'hof_part_no' => '1',
            'num_family_members' => 1,
            'num_literate_adults' => 0,
            'num_illiterate_adults' => 1,
        ]);

        // 2. Test Livewire component save flow
        Livewire::test(AnnapurnaYojanaForm::class)
            ->set('familyId', $familyId)
            ->set('appId', 'test-save-app-uuid')
            ->set('formData', $fullData)
            ->set('uploadedDocuments.1050_hof', 'doc.pdf')
            ->set('uploadedDocuments.102_hof', 'doc.pdf')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('showSuccessModal', true);

        // 3. Verify database updates
        $family = DB::connection('pgsql_annapurna')->table('dbt_apy.families')->where('id', $familyId)->first();
        $this->assertEquals('SUBMITTED', $family->application_status);
        $this->assertEquals(10, $family->next_level_role_id);
        $this->assertTrue((bool)$family->is_agreed);

        $member = DB::connection('pgsql_annapurna')->table('dbt_apy.family_members')->where('family_id', $familyId)->first();
        $this->assertEquals('SUBMITTED', $member->application_status);
        $this->assertEquals(10, $member->next_level_role_id);
    }
}
