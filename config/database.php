<?php

use Illuminate\Support\Str;

return [

    /*
    |--------------------------------------------------------------------------
    | Default Database Connection Name
    |--------------------------------------------------------------------------
    |
    | Here you may specify which of the database connections below you wish
    | to use as your default connection for database operations. This is
    | the connection which will be utilized unless another connection
    | is explicitly specified when you execute a query / statement.
    |
    */

    'default' => env('DB_CONNECTION', 'sqlite'),

    /*
    |--------------------------------------------------------------------------
    | Database Connections
    |--------------------------------------------------------------------------
    |
    | Below are all of the database connections defined for your application.
    | An example configuration is provided for each database system which
    | is supported by Laravel. You're free to add / remove connections.
    |
    */

    'connections' => [

        'sqlite' => [
            'driver' => 'sqlite',
            'url' => env('DB_URL'),
            'database' => env('DB_DATABASE', database_path('database.sqlite')),
            'prefix' => '',
            'foreign_key_constraints' => env('DB_FOREIGN_KEYS', true),
        ],

        'mysql' => [
            'driver' => 'mysql',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '3306'),
            'database' => env('DB_DATABASE', 'laravel'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => env('DB_CHARSET', 'utf8mb4'),
            'collation' => env('DB_COLLATION', 'utf8mb4_0900_ai_ci'),
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],
        'lb_scheme' => [
            'driver' => 'pgsql',
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '5432'),
            'database' => env('DB_DATABASE', 'laravel'),
            'username' => env('DB_USERNAME', 'postgres'),
            'password' => env('DB_PASSWORD', '12345'),
            'charset' => 'utf8',
            'prefix' => '',
            'schema' => 'pension',
            'sslmode' => 'prefer',
        ],

        'mariadb' => [
            'driver' => 'mariadb',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '3306'),
            'database' => env('DB_DATABASE', 'laravel'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => env('DB_CHARSET', 'utf8mb4'),
            'collation' => env('DB_COLLATION', 'utf8mb4_uca1400_ai_ci'),
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => null,
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                PDO::MYSQL_ATTR_SSL_CA => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

        'pgsql' => [
            'driver' => 'pgsql',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '5432'),
            'database' => env('DB_DATABASE', 'laravel'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'charset' => env('DB_CHARSET', 'utf8'),
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => 'public',
            'sslmode' => 'prefer',
            'application_name' => 'Annapurna-Laravel-default',
        ],

        'pgsql_apy_uat' => [
            'driver' => 'pgsql',
            'url' => env('DB_URL'),
            'host' => env('DB_APY_UAT_HOST', '10.176.56.59'),
            'port' => env('DB_APY_UAT_PORT', '5432'),
            'database' => env('DB_APY_UAT_DATABASE', 'apy_db_uat'),
            'username' => env('DB_APY_UAT_USERNAME', 'postgres'),
            'password' => env('DB_APY_UAT_PASSWORD', 'postgres'),
            'charset' => 'utf8',
            'prefix' => '',
            'prefix_indexes' => true,
            'schema' => env('DB_APY_UAT_SCHEMA', 'dbt_apy'),
            'search_path' => env('DB_APY_UAT_SCHEMA', 'dbt_apy'),
            'sslmode' => 'prefer',
            'application_name' => 'Annapurna-Laravel',
        ],
        'pgsql_jblbV2' => [
            'driver' => 'pgsql',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '5432'),
            'database' => env('DB_DATABASE', 'laravel'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'charset' => env('DB_CHARSET', 'utf8'),
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => 'public',
            'sslmode' => 'prefer',
            'application_name' => 'Annapurna-Laravel',
        ],

        'pgsql_jbpaywrite' => [
            'driver' => 'pgsql',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '5432'),
            'database' => env('JB_PAY_DB', 'laravel'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'charset' => env('DB_CHARSET', 'utf8'),
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => 'public',
            'sslmode' => 'prefer',
            'application_name' => 'Annapurna-Laravel',
        ],
        'pgsql_jbpayread' => [
            'driver' => 'pgsql',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '5432'),
            'database' => env('JB_PAY_DB', 'laravel'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'charset' => env('DB_CHARSET', 'utf8'),
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => 'public',
            'sslmode' => 'prefer',
            'application_name' => 'Annapurna-Laravel',
        ],
        'pgsql_lbpayread' => [
            'driver' => 'pgsql',
            'url' => env('DB_URL'),
            'host' => env('DB_PAY_HOST', '127.0.0.1'),
            'port' => env('DB_PAY_PORT', '5432'),
            'database' => env('LB_PAY_DB', 'laravel'),
            'username' => env('DB_PAY_USERNAME', 'root'),
            'password' => env('DB_PAY_PASSWORD', ''),
            'charset' => env('DB_CHARSET', 'utf8'),
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => 'public',
            'sslmode' => 'prefer',
            'application_name' => 'Annapurna-Laravel',
        ],
        'pgsql_lbpaywrite' => [
            'driver' => 'pgsql',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '5432'),
            'database' => env('LB_PAY_DB', 'laravel'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'charset' => env('DB_CHARSET', 'utf8'),
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => 'public',
            'sslmode' => 'prefer',
            'application_name' => 'Annapurna-Laravel',
        ],
        'pgsql_pay_read' => [
            'driver' => 'pgsql',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', 'localhost'),
            'port' => env('DB_PORT', '5432'),
            'database' => 'lb_payments_db',
            'username' => env('DB_USERNAME', 'postgres'),
            'password' => env('DB_PASSWORD', '12345'),
            'charset' => env('DB_CHARSET', 'utf8'),
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => 'public',
            'sslmode' => 'prefer',
            'application_name' => 'Annapurna-Laravel',
        ],
        'pgsql_app_read' => [
            'driver' => 'pgsql',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', 'localhost'),
            'port' => env('DB_PORT', '5432'),
            'database' => env('DB_DATABASE', 'lb_v2'),
            'username' => env('DB_USERNAME', 'postgres'),
            'password' => env('DB_PASSWORD', '12345'),
            'charset' => env('DB_CHARSET', 'utf8'),
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => 'public',
            'sslmode' => 'prefer',
            'application_name' => 'Annapurna-Laravel',
        ],

        'pgsql_annapurna' => [
            'driver' => 'pgsql',
            'url' => env('DB_URL'),
            'host' => env('ANNAPURNA_DB_HOST', '127.0.0.1'),
            'port' => env('ANNAPURNA_DB_PORT', '5434'),
            'database' => env('ANNAPURNA_DB_DATABASE', 'annapurna'),
            'username' => env('ANNAPURNA_DB_USERNAME', 'postgres'),
            'password' => env('ANNAPURNA_DB_PASSWORD', ''),
            'charset' => 'utf8',
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => 'public',
            'sslmode' => 'prefer',
            'application_name' => 'Annapurna-Laravel',
        ],

        /*
        |------------------------------------------------------------------
        | Zone-Based Connections (Read / Write per Zone)
        |------------------------------------------------------------------
        |
        | Each zone serves a group of districts. Read connections point
        | to read-replica servers; write connections point to primary
        | servers. District-to-zone mapping is in config/zone_database.php.
        |
        */

        // ── Zone 1 ───────────────────────────────────────────────────
        'zone1_read' => [
            'driver' => 'pgsql',
            'host' => env('DB_ZONE1_READ_HOST', '127.0.0.1'),
            'port' => env('DB_ZONE1_READ_PORT', env('DB_ZONE1_PORT', '5432')),
            'database' => env('DB_ZONE1_READ_DATABASE', env('DB_ZONE1_DATABASE', 'annapurna_zone1')),
            'username' => env('DB_ZONE1_READ_USERNAME', env('DB_ZONE1_USERNAME', 'postgres')),
            'password' => env('DB_ZONE1_READ_PASSWORD', env('DB_ZONE1_PASSWORD', '')),
            'charset' => 'utf8',
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => 'public',
            'sslmode' => 'prefer',
            'application_name' => 'Annapurna-Laravel-Web-z1-r',
        ],
        // 'zone1_read' => [
        //     'driver' => 'pgsql',
        //     'host' => env('DB_ZONE1_WRITE_HOST', '127.0.0.1'),
        //     'port' => env('DB_ZONE1_WRITE_PORT', env('DB_ZONE1_PORT', '5432')),
        //     'database' => env('DB_ZONE1_WRITE_DATABASE', env('DB_ZONE1_DATABASE', 'annapurna_zone1')),
        //     'username' => env('DB_ZONE1_WRITE_USERNAME', env('DB_ZONE1_USERNAME', 'postgres')),
        //     'password' => env('DB_ZONE1_WRITE_PASSWORD', env('DB_ZONE1_PASSWORD', '')),
        //     'charset' => 'utf8',
        //     'prefix' => '',
        //     'prefix_indexes' => true,
        //     'search_path' => 'public',
        //     'sslmode' => 'prefer',
        //     'application_name' => 'Annapurna-Laravel-Web-z1-w',
        // ],

        'zone1_write' => [
            'driver' => 'pgsql',
            'host' => env('DB_ZONE1_WRITE_HOST', '127.0.0.1'),
            'port' => env('DB_ZONE1_WRITE_PORT', env('DB_ZONE1_PORT', '5432')),
            'database' => env('DB_ZONE1_WRITE_DATABASE', env('DB_ZONE1_DATABASE', 'annapurna_zone1')),
            'username' => env('DB_ZONE1_WRITE_USERNAME', env('DB_ZONE1_USERNAME', 'postgres')),
            'password' => env('DB_ZONE1_WRITE_PASSWORD', env('DB_ZONE1_PASSWORD', '')),
            'charset' => 'utf8',
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => 'public',
            'sslmode' => 'prefer',
            'application_name' => 'Annapurna-Laravel-Web-z1-w',
        ],

        // ── Zone 2 ───────────────────────────────────────────────────
        'zone2_read' => [
            'driver' => 'pgsql',
            'host' => env('DB_ZONE2_READ_HOST', '127.0.0.1'),
            'port' => env('DB_ZONE2_READ_PORT', env('DB_ZONE2_PORT', '5432')),
            'database' => env('DB_ZONE2_READ_DATABASE', env('DB_ZONE2_DATABASE', 'annapurna_zone2')),
            'username' => env('DB_ZONE2_READ_USERNAME', env('DB_ZONE2_USERNAME', 'postgres')),
            'password' => env('DB_ZONE2_READ_PASSWORD', env('DB_ZONE2_PASSWORD', '')),
            'charset' => 'utf8',
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => 'public',
            'sslmode' => 'prefer',
            'application_name' => 'Annapurna-Laravel-Web-z2-r',
        ],

        'zone2_write' => [
            'driver' => 'pgsql',
            'host' => env('DB_ZONE2_WRITE_HOST', '127.0.0.1'),
            'port' => env('DB_ZONE2_WRITE_PORT', env('DB_ZONE2_PORT', '5432')),
            'database' => env('DB_ZONE2_WRITE_DATABASE', env('DB_ZONE2_DATABASE', 'annapurna_zone2')),
            'username' => env('DB_ZONE2_WRITE_USERNAME', env('DB_ZONE2_USERNAME', 'postgres')),
            'password' => env('DB_ZONE2_WRITE_PASSWORD', env('DB_ZONE2_PASSWORD', '')),
            'charset' => 'utf8',
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => 'public',
            'sslmode' => 'prefer',
            'application_name' => 'Annapurna-Laravel-Web-z2-w',
        ],

        'psql_mis' => [
            'driver' => 'pgsql',
            'host' => env('DB_AUTH_READ_HOST', '127.0.0.1'),
            'port' => env('DB_AUTH_READ_PORT', '5432'),
            'database' => env('DB_AUTH_DATABASE', 'annapurna_zone2'),
            'username' => env('DB_AUTH_READ_USERNAME', 'postgres'),
            'password' => env('DB_AUTH_READ_PASSWORD', ''),
            'charset' => 'utf8',
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => 'public',
            'sslmode' => 'prefer',
            'application_name' => 'Annapurna-Laravel-Web-mis',
        ],

        'psql_conRead' => [
            'driver' => 'pgsql',
            'host' => env('DB_AUTH_READ_HOST', '127.0.0.1'),
            'port' => env('DB_AUTH_READ_PORT', '5432'),
            'database' => env('DB_AUTH_DATABASE_READ', 'annapurna_consolidate'),
            'username' => env('DB_AUTH_READ_USERNAME', 'postgres'),
            'password' => env('DB_AUTH_READ_PASSWORD', ''),
            'charset' => 'utf8',
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => 'public',
            'sslmode' => 'prefer',
            'application_name' => 'Annapurna-Laravel-Web-con-r',
        ],

        'psql_conWrite' => [
            'driver' => 'pgsql',
            'host' => env('DB_AUTH_WRITE_HOST', '127.0.0.1'),
            'port' => env('DB_AUTH_WRITE_PORT', '5432'),
            'database' => env('DB_AUTH_DATABASE', 'annapurna_consolidate'),
            'username' => env('DB_AUTH_WRITE_USERNAME', 'postgres'),
            'password' => env('DB_AUTH_WRITE_PASSWORD', ''),
            'charset' => 'utf8',
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => 'public',
            'sslmode' => 'prefer',
            'application_name' => 'Annapurna-Laravel-Web-con-w',
        ],

        // // ── Zone 3 ───────────────────────────────────────────────────
        // 'zone3_read' => [
        //     'driver'         => 'pgsql',
        //     'host'           => env('DB_ZONE3_READ_HOST', '127.0.0.1'),
        //     'port'           => env('DB_ZONE3_PORT', '5432'),
        //     'database'       => env('DB_ZONE3_DATABASE', 'annapurna_zone3'),
        //     'username'       => env('DB_ZONE3_USERNAME', 'postgres'),
        //     'password'       => env('DB_ZONE3_PASSWORD', ''),
        //     'charset'        => 'utf8',
        //     'prefix'         => '',
        //     'prefix_indexes' => true,
        //     'search_path'    => 'public',
        //     'sslmode'        => 'prefer',
        // ],

        // 'zone3_write' => [
        //     'driver'         => 'pgsql',
        //     'host'           => env('DB_ZONE3_WRITE_HOST', '127.0.0.1'),
        //     'port'           => env('DB_ZONE3_PORT', '5432'),
        //     'database'       => env('DB_ZONE3_DATABASE', 'annapurna_zone3'),
        //     'username'       => env('DB_ZONE3_USERNAME', 'postgres'),
        //     'password'       => env('DB_ZONE3_PASSWORD', ''),
        //     'charset'        => 'utf8',
        //     'prefix'         => '',
        //     'prefix_indexes' => true,
        //     'search_path'    => 'public',
        //     'sslmode'        => 'prefer',
        // ],

        'sqlsrv' => [
            'driver' => 'sqlsrv',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', 'localhost'),
            'port' => env('DB_PORT', '1433'),
            'database' => env('DB_DATABASE', 'laravel'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'charset' => env('DB_CHARSET', 'utf8'),
            'prefix' => '',
            'prefix_indexes' => true,
            // 'encrypt' => env('DB_ENCRYPT', 'yes'),
            // 'trust_server_certificate' => env('DB_TRUST_SERVER_CERTIFICATE', 'false'),
        ],


    ],
    'psql_conRead' => [
        'driver' => 'pgsql',
        'host' => env('DB_AUTH_READ_HOST', '127.0.0.1'),
        'port' => env('DB_AUTH_READ_PORT', '5432'),
        'database' => env('DB_AUTH_DATABASE', 'annapurna_consolidate'),
        'username' => env('DB_AUTH_READ_USERNAME', 'postgres'),
        'password' => env('DB_AUTH_READ_PASSWORD', ''),
        'charset' => 'utf8',
        'prefix' => '',
        'prefix_indexes' => true,
        'search_path' => 'public',
        'sslmode' => 'prefer',
    ],

    'psql_conWrite' => [
        'driver' => 'pgsql',
        'host' => env('DB_AUTH_WRITE_HOST', '127.0.0.1'),
        'port' => env('DB_AUTH_WRITE_PORT', '5432'),
        'database' => env('DB_AUTH_DATABASE', 'annapurna_consolidate'),
        'username' => env('DB_AUTH_WRITE_USERNAME', 'postgres'),
        'password' => env('DB_AUTH_WRITE_PASSWORD', ''),
        'charset' => 'utf8',
        'prefix' => '',
        'prefix_indexes' => true,
        'search_path' => 'public',
        'sslmode' => 'prefer',
    ],
    /*
    |--------------------------------------------------------------------------
    | Migration Repository Table
    |--------------------------------------------------------------------------
    |
    | This table keeps track of all the migrations that have already run for
    | your application. Using this information, we can determine which of
    | the migrations on disk haven't actually been run on the database.
    |
    */

    'migrations' => [
        'table' => 'migrations',
        'update_date_on_publish' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Redis Databases
    |--------------------------------------------------------------------------
    |
    | Redis is an open source, fast, and advanced key-value store that also
    | provides a richer body of commands than a typical key-value system
    | such as Memcached. You may define your connection settings here.
    |
    */

    'redis' => [

        'client' => env('REDIS_CLIENT', 'phpredis'),

        'options' => [
            'cluster' => env('REDIS_CLUSTER', 'redis'),
            'prefix' => env('REDIS_PREFIX', Str::slug(env('APP_NAME', 'laravel'), '_') . '_database_'),
        ],

        'default' => [
            'url' => env('REDIS_URL'),
            'host' => env('REDIS_HOST', '127.0.0.1'),
            'username' => env('REDIS_USERNAME'),
            'password' => env('REDIS_PASSWORD'),
            'port' => env('REDIS_PORT', '6379'),
            'database' => env('REDIS_DB', '0'),
        ],

        'cache' => [
            'url' => env('REDIS_URL'),
            'host' => env('REDIS_HOST', '127.0.0.1'),
            'username' => env('REDIS_USERNAME'),
            'password' => env('REDIS_PASSWORD'),
            'port' => env('REDIS_PORT', '6379'),
            'database' => env('REDIS_CACHE_DB', '1'),
        ],

    ],

];
