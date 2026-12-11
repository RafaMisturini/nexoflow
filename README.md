# NexoFlow

Sistema web para controle da produção da injetora e do acabamento, registro de perdas e avaliação mensal dos colaboradores.

## Funcionalidades

- Cadastro de colaboradores, produtos e setores.
- Registro da produção do acabamento por colaborador.
- Registro da produção da injetora por referência.
- Controle de avarias e cálculo do prejuízo estimado.
- Definição de metas e avaliação mensal.
- Painel com indicadores e relatórios com filtros, exportação CSV e impressão ou salvamento em PDF.
- Correções com histórico e exclusão definitiva de lançamentos de produção restrita ao gerente.
- Controle de acesso para gerente, líderes e embalador.
- Recuperação de senha por e-mail.

## Tecnologias

PHP, Laravel 12, MySQL/MariaDB, Blade, Tailwind CSS, Alpine.js e Vite.

## Executar o projeto

Requer PHP 8.2 ou superior, Composer, Node.js e MySQL/MariaDB.

```bash
composer install
npm ci
```

Crie o arquivo `.env` a partir do `.env.example` e configure a conexão com o banco de dados. Para recuperar senhas por e-mail, configure também o envio SMTP.

```bash
php artisan key:generate
php artisan migrate
php artisan storage:link
npm run build
php artisan serve
```

Acesse http://127.0.0.1:8000/login com uma conta cadastrada. O serviço do banco de dados deve estar em execução.

### Primeiro acesso

Não há cadastro público nem conta padrão. Em uma instalação nova, crie o primeiro gerente pelo terminal:

```bash
php artisan tinker
```

```php
App\Models\User::create([
    'name' => 'Gerente',
    'email' => 'gerente@example.com',
    'password' => 'SUBSTITUA_POR_UMA_SENHA_FORTE',
    'perfil' => 'gerente',
    'ativo' => true,
]);
```

Substitua o e-mail e a senha antes de executar. O Model aplica hash à senha. As demais contas são administradas pelo gerente na interface.

## Organização do código

- `app/Http/Controllers`: recebe as requisições e coordena as ações.
- `app/Http/Requests` e `app/Policies`: validação de dados e autorização.
- `app/Models`: entidades e relacionamentos do banco de dados.
- `app/Services`: regras de metas, premiação, fechamento e exclusão de produção.
- `resources/views`: interfaces Blade.
- `resources/css` e `resources/js`: estilos e interações responsivas.
- `database/migrations`: estrutura do banco de dados.
- `tests/Feature`: testes das funcionalidades e permissões.

## Testes

```bash
php artisan test
```

Os testes automatizados utilizam SQLite em memória.

Os testes são executados localmente, sob demanda; não há execução automática no GitHub.

## Situação do projeto

Projeto acadêmico com funcionalidades implementadas e verificação funcional. A implantação na empresa e a medição de resultados operacionais ainda são etapas futuras.

Credenciais, dados reais, fotos de perdas e arquivos locais do banco não fazem parte do repositório. A configuração compartilhável fica em `.env.example`.

## Autor

Rafael Misturini — Análise e Desenvolvimento de Sistemas, UNIFTEC.
