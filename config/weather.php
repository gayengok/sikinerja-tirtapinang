<?php

return [
    'enabled' => env('WEATHER_ENABLED', false),
    'endpoint' => env('WEATHER_ENDPOINT', 'https://api.open-meteo.com/v1/forecast'),
    'api_key' => env('WEATHER_API_KEY'),
    'offices' => [
        'kolom_utama' => [
            'name' => 'Kantor Utama Tirta Pinang',
            'latitude' => -2.1445628157571552,
            'longitude' => 106.10103969815022,
        ],
        'kolong_bacang' => [
            'name' => 'Kantor Bacang Tirta Pinang',
            'latitude' => -2.1247231211314443,
            'longitude' => 106.14431485971076,
        ],
    ],
];
