<?php

return [
    // Paths are rebased at runtime in AppServiceProvider for subdirectory installs.
    'use_cdn' => false,

    'root_script' => [
        'cdn' => 'https://cdn.jsdelivr.net/npm/@flasher/flasher@1.3.1/dist/flasher.min.js',
        'local' => '/vendor/flasher/flasher.min.js',
    ],

    'styles' => [
        'cdn' => 'https://cdn.jsdelivr.net/npm/@flasher/flasher@1.3.1/dist/flasher.min.css',
        'local' => '/vendor/flasher/flasher.min.css',
    ],
];
