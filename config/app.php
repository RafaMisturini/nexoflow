<?php

return [

    /*
     * Nome do sistema.
     * Nome exibido em notificações e na interface.
     */

    'name' => env('APP_NAME', 'Laravel'),

    /*
     * Ambiente do sistema.
     * Define o ambiente de execução e pode ser configurado no arquivo .env.
     */

    'env' => env('APP_ENV', 'production'),

    /*
     * Modo de depuração.
     * Controla a exibição de detalhes dos erros. Desative em produção.
     */

    'debug' => (bool) env('APP_DEBUG', false),

    /*
     * Endereço do sistema.
     * Endereço base usado pelo Artisan para gerar links.
     */

    'url' => env('APP_URL', 'http://localhost'),

    /*
     * Fuso horário.
     * Fuso padrão usado pelas funções de data e hora do PHP.
     */

    'timezone' => 'UTC',

    /*
     * Idioma do sistema.
     * Define os idiomas usados para traduções e dados de exemplo.
     */

    'locale' => 'pt_BR',

    'fallback_locale' => 'pt_BR',

    'faker_locale' => env('APP_FAKER_LOCALE', 'en_US'),

    /*
     * Chave de criptografia.
     * Chave usada pelo Laravel para proteger valores criptografados.
     */

    'cipher' => 'AES-256-CBC',

    'key' => env('APP_KEY'),

    'previous_keys' => [
        ...array_filter(
            explode(',', env('APP_PREVIOUS_KEYS', ''))
        ),
    ],

    /*
     * Modo de manutenção.
     * Define onde o estado de manutenção é guardado. O cache permite compartilhar esse estado entre servidores.
     */

    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'database'),
    ],

];
