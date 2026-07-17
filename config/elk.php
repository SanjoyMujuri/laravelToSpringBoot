<?php

return [
    'connections' => [
        'track_application' => [
            'host' => env('ELK_HOST_SEARCH_APP', 'http://172.25.145.141:9200'),
            'host_ip' => env('ELK_HOST_IP'),
            'username' => env('ELK_USERNAME'),
            'password' => env('ELK_PASSWORD'),
            'index' => env('ELK_INDEX', 'fldc_family_member_all_details'),
            'elk_db' => env('ELK_DB', 2), // 0: ELK only, 1: DB only, 2: ELK then DB fallback
        ],
    ],
];
