<?php

use Illuminate\Support\Str;

return [

    /*
     * Armazenamento padrão de sessões.
     * Define como o Laravel guarda os dados da sessão entre requisições.
     */

    'driver' => env('SESSION_DRIVER', 'database'),

    /*
     * Duração da sessão.
     * Define o tempo de inatividade em minutos e a opção de expirar ao fechar o navegador.
     */

    'lifetime' => (int) env('SESSION_LIFETIME', 120),

    'expire_on_close' => env('SESSION_EXPIRE_ON_CLOSE', false),

    /*
     * Criptografia da sessão.
     * Controla se os dados da sessão serão criptografados antes de serem armazenados.
     */

    'encrypt' => env('SESSION_ENCRYPT', false),

    /*
     * Pasta das sessões.
     * Local dos arquivos quando o armazenamento de sessão usa o disco.
     */

    'files' => storage_path('framework/sessions'),

    /*
     * Conexão das sessões.
     * Conexão usada quando as sessões são guardadas no banco ou no Redis.
     */

    'connection' => env('SESSION_CONNECTION'),

    /*
     * Tabela das sessões.
     * Tabela usada pelo armazenamento de sessão em banco de dados.
     */

    'table' => env('SESSION_TABLE', 'sessions'),

    /*
     * Cache das sessões.
     * Armazenamento de cache usado pelos mecanismos de sessão que dependem dele.
     */

    'store' => env('SESSION_STORE'),

    /*
     * Limpeza de sessões expiradas.
     * Probabilidade de executar a limpeza em cada requisição.
     */

    'lottery' => [2, 100],

    /*
     * Nome do cookie de sessão.
     * Nome do cookie usado pelo navegador para identificar a sessão.
     */

    'cookie' => env(
        'SESSION_COOKIE',
        Str::slug(env('APP_NAME', 'laravel'), '_').'_session'
    ),

    /*
     * Caminho do cookie de sessão.
     * Define em quais caminhos do endereço o navegador envia o cookie.
     */

    'path' => env('SESSION_PATH', '/'),

    /*
     * Domínio do cookie de sessão.
     * Define para quais domínios e subdomínios o navegador envia o cookie.
     */

    'domain' => env('SESSION_DOMAIN'),

    /*
     * Cookie somente por HTTPS.
     * Restringe o envio do cookie a conexões seguras quando ativado.
     */

    'secure' => env('SESSION_SECURE_COOKIE'),

    /*
     * Cookie inacessível ao JavaScript.
     * Quando ativado, o navegador restringe o acesso ao cookie às requisições HTTP.
     */

    'http_only' => env('SESSION_HTTP_ONLY', true),

    /*
     * Política SameSite.
     * Controla o envio do cookie em requisições entre sites e ajuda a reduzir ataques CSRF.
     */

    'same_site' => env('SESSION_SAME_SITE', 'lax'),

    /*
     * Cookies particionados.
     * Vincula o cookie ao site principal em contextos entre sites. Requer Secure e SameSite none.
     */

    'partitioned' => env('SESSION_PARTITIONED_COOKIE', false),

];
