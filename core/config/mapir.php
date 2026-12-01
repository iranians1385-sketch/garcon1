<?php

return [
    'api_key' => env('MAPIR_API_KEY', ''),
    'base_url' => env('MAPIR_BASE_URL', 'https://map.ir'),
    'tile_url' => env(
        'MAPIR_TILE_URL',
        'https://map.ir/shiveh/xyz/1.0.0/Shiveh:Shiveh@EPSG:3857@png/{z}/{x}/{y}.png'
    ),
];
