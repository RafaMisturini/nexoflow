<?php

return [

    /*
     * Padrões de autenticação.
     * Define o mecanismo de autenticação e a configuração de recuperação de senha usados por padrão.
     */

    'defaults' => [
        'guard' => env('AUTH_GUARD', 'web'),
        'passwords' => env('AUTH_PASSWORD_BROKER', 'users'),
    ],

    /*
     * Mecanismos de autenticação.
     * Define como o sistema mantém a autenticação. A configuração web usa sessões.
     */

    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'users',
        ],
    ],

    /*
     * Provedores de usuários.
     * Define como o sistema busca usuários no banco de dados.
     */

    'providers' => [
        'users' => [
            'driver' => 'eloquent',
            'model' => env('AUTH_MODEL', App\Models\User::class),
        ],

        // 'users' => [
        //     'driver' => 'database',
        //     'table' => 'users',
        // ],
    ],

    /*
     * Redefinição de senha.
     * Define onde os tokens são guardados, quanto tempo duram e o intervalo mínimo entre solicitações.
     */

    'passwords' => [
        'users' => [
            'provider' => 'users',
            'table' => env('AUTH_PASSWORD_RESET_TOKEN_TABLE', 'password_reset_tokens'),
            'expire' => 60,
            'throttle' => 60,
        ],
    ],

    /*
     * Prazo de confirmação da senha.
     * Tempo em segundos até o sistema solicitar a senha novamente.
     */

    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),

];
