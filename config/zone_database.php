<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Zone
    |--------------------------------------------------------------------------
    |
    | The default zone to use when a district does not match any configured
    | zone. This ensures queries always have a valid connection.
    |
    */

    'default_zone' => env('ZONE_DB_DEFAULT', 'zone1'),

    /*
    |--------------------------------------------------------------------------
    | Number of Active Zones
    |--------------------------------------------------------------------------
    |
    | Configure how many zones are active (2 or 3). When set to 2, only
    | zone1 and zone2 connections will be used. Districts assigned to
    | zone3 will fall back to the default zone.
    |
    */

    'active_zones' => (int) env('ZONE_DB_ACTIVE_ZONES', 1),

    /*
    |--------------------------------------------------------------------------
    | Zone Definitions
    |--------------------------------------------------------------------------
    |
    | Each zone contains a list of district codes (IDs) and references to
    | the read and write database connection names defined in database.php.
    |
    | Modify the 'districts' arrays to assign specific district codes
    | to each zone based on your deployment topology.
    |
    */

    'zones' => [

        'zone1' => [
            'label'      => 'Zone 1',
            'districts'  => array_map('intval', array_filter(explode(',', env('ZONE1_DISTRICT_CODES', '1,2,3,4,5,6,7,8')))),
            'zone_read'  => 'zone1_read',
            'zone_write' => 'zone1_write',
        ],

        // 'zone2' => [
        //     'label'      => 'Zone 2',
        //     'districts'  => array_map('intval', array_filter(explode(',', env('ZONE2_DISTRICT_CODES', '9,10,11,12,13,14,15,16')))),
        //     'zone_read'  => 'zone2_read',
        //     'zone_write' => 'zone2_write',
        // ],

        // 'zone3' => [
        //     'label'      => 'Zone 3',
        //     'districts'  => array_map('intval', array_filter(explode(',', env('ZONE3_DISTRICT_CODES', '17,18,19,20,21,22,23')))),
        //     'zone_read'  => 'zone3_read',
        //     'zone_write' => 'zone3_write',
        // ],

    ],

];
