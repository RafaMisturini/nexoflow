<?php

return [

    /*
     * Disco padrão de arquivos.
     * Armazenamento usado quando o código não informa outro disco.
     */

    'default' => env('FILESYSTEM_DISK', 'local'),

    /*
     * Discos de armazenamento.
     * Define onde os arquivos privados, públicos e remotos são guardados.
     */

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => true,
            'throw' => false,
            'report' => false,
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => env('APP_URL').'/storage',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => false,
            'report' => false,
        ],

    ],

    /*
     * Links simbólicos.
     * Define os atalhos criados pelo comando storage:link.
     */

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
