<?php

namespace Tests\Feature;

use App\Facades\ZoneDB;
use App\Models\User;
use Illuminate\Database\Events\ConnectionEstablished;
use Illuminate\Database\SQLiteConnection;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class SQLiteConnectionNoCast extends SQLiteConnection
{
    public function selectOne($query, $bindings = [], $useReadPdo = true)
    {
        $query = str_replace('::uuid', '', $query);
        return parent::selectOne($query, $bindings, $useReadPdo);
    }

    public function select($query, $bindings = [], $useReadPdo = true)
    {
        $query = str_replace('::uuid', '', $query);
        return parent::select($query, $bindings, $useReadPdo);
    }
}

class AnnapurnaYojanaVerificationControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Register custom sqlite resolver on the standard sqlite driver
        Connection::resolverFor('sqlite', function ($connection, $database, $prefix, $config) {
            return new SQLiteConnectionNoCast($connection, $database, $prefix, $config);
        });

        // Mock ZoneDB connections
        ZoneDB::shouldReceive('getWriteConnection')
            ->zeroOrMoreTimes()
            ->andReturn('pgsql_annapurna');

        ZoneDB::shouldReceive('getReadConnection')
            ->zeroOrMoreTimes()
            ->andReturn('pgsql_annapurna');

        // Set up pgsql_annapurna connection config to use SQLite in-memory
        Config::set('database.connections.pgsql_annapurna', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);

        // Establish connection listener to attach and create the schema structure for SQLite
        Event::listen(ConnectionEstablished::class, function (ConnectionEstablished $event) {
            if ($event->connectionName === 'pgsql_annapurna') {
                $event->connection->statement("ATTACH DATABASE ':memory:' AS dbt_apy");
                
                $event->connection->statement('
                    CREATE TABLE IF NOT EXISTS dbt_apy.families (
                        id VARCHAR PRIMARY KEY,
                        tmp_application_id VARCHAR,
                        app_serial VARCHAR,
                        created_by_dist_code INTEGER,
                        created_by_local_body_code INTEGER,
                        next_level_role_id INTEGER,
                        application_status VARCHAR,
                        lgd_district_code INTEGER,
                        area_type VARCHAR,
                        lgd_block_mc_code INTEGER,
                        lgd_gp_ward_code INTEGER,
                        address TEXT,
                        has_digital_ration_card BOOLEAN,
                        ration_card_household_id VARCHAR,
                        lifting_monthly_ration BOOLEAN,
                        total_family_members INTEGER,
                        no_of_literate_adults INTEGER,
                        no_of_illiterate_adults INTEGER,
                        total_annual_family_income INTEGER,
                        is_agreed BOOLEAN,
                        create_mode VARCHAR,
                        is_deleted BOOLEAN DEFAULT 0,
                        verification_datetime TIMESTAMP,
                        approval_datetime TIMESTAMP
                    )
                ');

                $event->connection->statement('
                    CREATE TABLE IF NOT EXISTS dbt_apy.family_members (
                        id VARCHAR PRIMARY KEY,
                        family_id VARCHAR,
                        family_serial VARCHAR,
                        next_level_role_id INTEGER,
                        application_status VARCHAR,
                        created_by_dist_code INTEGER,
                        lgd_district_code INTEGER,
                        lgd_block_mc_code INTEGER,
                        lgd_gp_ward_code INTEGER,
                        member_name VARCHAR,
                        is_hof BOOLEAN,
                        applying_for_annapurna_bhandar BOOLEAN,
                        relation_with_head_of_family VARCHAR,
                        aadhaar_no VARCHAR,
                        mobile_no VARCHAR,
                        gender VARCHAR,
                        date_of_birth VARCHAR,
                        is_deleted BOOLEAN DEFAULT 0,
                        verification_datetime TIMESTAMP,
                        approval_datetime TIMESTAMP
                    )
                ');

                $event->connection->statement('
                    CREATE TABLE IF NOT EXISTS dbt_apy.accept_reject_info (
                        id INTEGER PRIMARY KEY AUTOINCREMENT,
                        tmp_application_id VARCHAR,
                        lgd_district_code INTEGER,
                        created_by_dist_code INTEGER,
                        created_by_local_body_code INTEGER,
                        op_type VARCHAR,
                        user_id INTEGER,
                        new_data TEXT,
                        old_data TEXT,
                        remarks TEXT,
                        ip_address VARCHAR,
                        app_serial VARCHAR,
                        family_serial VARCHAR,
                        family_id VARCHAR,
                        member_id VARCHAR,
                        updated_at TIMESTAMP,
                        created_at TIMESTAMP
                    )
                ');
            }
        });

        // Set up the default SQLite database structures in memory
        DB::statement('CREATE TABLE IF NOT EXISTS users (id INTEGER PRIMARY KEY AUTOINCREMENT, name VARCHAR, email VARCHAR, password VARCHAR, created_at TIMESTAMP, updated_at TIMESTAMP)');
        DB::statement('CREATE TABLE IF NOT EXISTS districts (id INTEGER PRIMARY KEY AUTOINCREMENT, name VARCHAR, lgd_code VARCHAR)');
        DB::statement('CREATE TABLE IF NOT EXISTS blocks (id INTEGER PRIMARY KEY AUTOINCREMENT, name VARCHAR, lgd_code VARCHAR)');
        DB::statement('CREATE TABLE IF NOT EXISTS municipalities (id INTEGER PRIMARY KEY AUTOINCREMENT, name VARCHAR, lgd_code VARCHAR)');
        DB::statement('CREATE TABLE IF NOT EXISTS panchayats (id INTEGER PRIMARY KEY AUTOINCREMENT, name VARCHAR, lgd_code VARCHAR)');
        DB::statement('CREATE TABLE IF NOT EXISTS wards (id INTEGER PRIMARY KEY AUTOINCREMENT, name VARCHAR, lgd_code VARCHAR)');

        // Encrypt the district ID and local body ID in session
        session(['lgd_session' => [
            'district_id' => Crypt::encryptString('12'),
            'block_id' => Crypt::encryptString('345'),
        ]]);
    }

    private function createMockUser(): User
    {
        $user = new User();
        $user->id = 1;
        $user->name = 'Test User';
        $user->email = 'test@example.com';
        $user->save();
        return $user;
    }

    /** @test */
    public function test_accept_family_endpoint_saves_successfully()
    {
        $user = $this->createMockUser();

        // Seed a family
        $familyId = '11111111-2222-3333-4444-555555555555';
        DB::connection('pgsql_annapurna')->table('dbt_apy.families')->insert([
            'id' => $familyId,
            'tmp_application_id' => 'TMP-001',
            'app_serial' => '10001',
            'created_by_dist_code' => 12,
            'created_by_local_body_code' => 345,
            'next_level_role_id' => 10,
            'application_status' => 'SUBMITTED',
            'lgd_district_code' => 12,
        ]);

        DB::connection('pgsql_annapurna')->table('dbt_apy.family_members')->insert([
            'id' => '22222222-3333-4444-5555-666666666666',
            'family_id' => $familyId,
            'family_serial' => '10001-01',
            'next_level_role_id' => 10,
            'application_status' => 'SUBMITTED',
            'created_by_dist_code' => 12,
            'lgd_district_code' => 12,
            'member_name' => 'Member One',
            'is_hof' => true,
        ]);

        $response = $this->actingAs($user)
            ->post(route('annapurna-yojana.accept-family'), [
                'family_id' => $familyId,
                'lgd_district_code' => '12',
                'remarks' => 'Accepting family application',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Assert that statuses are updated in the tables
        $family = DB::connection('pgsql_annapurna')->table('dbt_apy.families')->where('id', $familyId)->first();
        $member = DB::connection('pgsql_annapurna')->table('dbt_apy.family_members')->where('family_id', $familyId)->first();

        $this->assertEquals('ACCEPTED', $family->application_status);
        $this->assertEquals(18, $family->next_level_role_id);
        $this->assertEquals('ACCEPTED', $member->application_status);
        $this->assertEquals(18, $member->next_level_role_id);

        // Check that log entries are recorded
        $logs = DB::connection('pgsql_annapurna')->table('dbt_apy.accept_reject_info')->get();
        $this->assertGreaterThan(0, $logs->count());
    }

    /** @test */
    public function test_reject_family_endpoint_saves_successfully()
    {
        $user = $this->createMockUser();

        $familyId = '11111111-2222-3333-4444-555555555555';
        DB::connection('pgsql_annapurna')->table('dbt_apy.families')->insert([
            'id' => $familyId,
            'tmp_application_id' => 'TMP-001',
            'app_serial' => '10001',
            'created_by_dist_code' => 12,
            'created_by_local_body_code' => 345,
            'next_level_role_id' => 10,
            'application_status' => 'SUBMITTED',
            'lgd_district_code' => 12,
        ]);

        DB::connection('pgsql_annapurna')->table('dbt_apy.family_members')->insert([
            'id' => '22222222-3333-4444-5555-666666666666',
            'family_id' => $familyId,
            'family_serial' => '10001-01',
            'next_level_role_id' => 10,
            'application_status' => 'SUBMITTED',
            'created_by_dist_code' => 12,
            'lgd_district_code' => 12,
            'member_name' => 'Member One',
            'is_hof' => true,
        ]);

        // Post to the reject-family endpoint
        $response = $this->actingAs($user)
            ->post(route('annapurna-yojana.reject-family'), [
                'family_id' => $familyId,
                'remarks' => 'Rejecting family application because criteria not met',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Confirm DB status update
        $family = DB::connection('pgsql_annapurna')->table('dbt_apy.families')->where('id', $familyId)->first();
        $this->assertEquals('REJECTED', $family->application_status);
        $this->assertEquals(-100, $family->next_level_role_id);
    }

    /** @test */
    public function test_recommend_for_enquiry_endpoint_saves_successfully()
    {
        $user = $this->createMockUser();

        $familyId = '11111111-2222-3333-4444-555555555555';
        DB::connection('pgsql_annapurna')->table('dbt_apy.families')->insert([
            'id' => $familyId,
            'tmp_application_id' => 'TMP-001',
            'app_serial' => '10001',
            'created_by_dist_code' => 12,
            'created_by_local_body_code' => 345,
            'next_level_role_id' => 10,
            'application_status' => 'SUBMITTED',
            'lgd_district_code' => 12,
        ]);

        DB::connection('pgsql_annapurna')->table('dbt_apy.family_members')->insert([
            'id' => '22222222-3333-4444-5555-666666666666',
            'family_id' => $familyId,
            'family_serial' => '10001-01',
            'next_level_role_id' => 10,
            'application_status' => 'SUBMITTED',
            'created_by_dist_code' => 12,
            'lgd_district_code' => 12,
            'member_name' => 'Member One',
            'is_hof' => true,
        ]);

        // Post to the recommend-enquiry endpoint
        $response = $this->actingAs($user)
            ->post(route('annapurna-yojana.recommend-enquiry'), [
                'family_id' => $familyId,
                'remarks' => 'Enquiry recommended for clarification',
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        // Confirm DB status update
        $family = DB::connection('pgsql_annapurna')->table('dbt_apy.families')->where('id', $familyId)->first();
        $this->assertEquals('SENT_FOR_ENQUIRY', $family->application_status);
        $this->assertEquals(11, $family->next_level_role_id);
    }
}
