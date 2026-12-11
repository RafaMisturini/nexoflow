<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{

    public function register(): void
    {

    }


    public function boot(): void
    {
        ResetPassword::toMailUsing(function ($usuario, string $token) {
            $url = route('password.reset', [
                'token' => $token,
                'email' => $usuario->getEmailForPasswordReset(),
            ]);
            $minutos = config('auth.passwords.users.expire', 60);

            return (new MailMessage)
                ->subject('Redefinir senha do NexoFlow')
                ->greeting('Olá, '.$usuario->name.'!')
                ->line('Recebemos uma solicitação para redefinir a senha da sua conta.')
                ->action('Redefinir senha', $url)
                ->line('Este link expira em '.$minutos.' minutos.')
                ->line('Se você não solicitou a alteração, pode ignorar este e-mail.')
                ->salutation('Equipe NexoFlow');
        });

        Gate::define('gerenciar-desempenho', fn (User $usuario) => $usuario->ativo && $usuario->perfil === 'gerente');
        Gate::define('consultar-relatorios', fn (User $usuario) => $usuario->ativo && $usuario->perfil === 'gerente');
        Gate::define('gerenciar-gerentes', fn (User $usuario) => $usuario->ativo && $usuario->perfil === 'gerente');
    }
}
