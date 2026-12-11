<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_password_link_screen_can_be_rendered(): void
    {
        $response = $this->get('/forgot-password');

        $response->assertStatus(200);
    }

    public function test_reset_password_link_can_be_requested(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_reset_password_screen_can_be_rendered(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $response = $this->get(route('password.reset', ['token' => $notification->token, 'email' => $user->email]));

            $response->assertStatus(200);

            return true;
        });
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $response = $this->post('/reset-password', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'password',
                'password_confirmation' => 'password',
            ]);

            $response
                ->assertSessionHasNoErrors()
                ->assertRedirect(route('login'));

            return true;
        });
    }

    public function test_link_do_gerente_altera_senha_e_nao_pode_ser_reutilizado(): void
    {
        Notification::fake();
        $usuario = User::factory()->create(['perfil' => 'gerente', 'ativo' => true]);
        $this->get(route('login'))->assertOk()->assertSee(route('password.request'));
        $this->post(route('password.email'), ['email' => $usuario->email])->assertSessionHasNoErrors();
        Notification::assertSentTo($usuario, ResetPassword::class, function ($notificacao) use ($usuario) {
            $mensagem = $notificacao->toMail($usuario);
            $this->assertSame('Redefinir senha do NexoFlow', $mensagem->subject);
            $dados = ['token' => $notificacao->token, 'email' => $usuario->email,
                'password' => 'NovaSenha2026!', 'password_confirmation' => 'NovaSenha2026!'];
            $this->post(route('password.store'), $dados)->assertSessionHasNoErrors();
            $this->assertTrue(\Illuminate\Support\Facades\Hash::check($dados['password'], $usuario->fresh()->password));
            $this->get($mensagem->actionUrl)->assertRedirect(route('password.request'))->assertSessionHasErrors('email');
            $this->post(route('password.store'), $dados)->assertSessionHasErrors('email');

            return true;
        });
    }

    public function test_link_expirado_nao_altera_senha(): void
    {
        Notification::fake();
        $usuario = User::factory()->create();
        $this->post(route('password.email'), ['email' => $usuario->email]);
        Notification::assertSentTo($usuario, ResetPassword::class, function ($notificacao) use ($usuario) {
            $this->travel(61)->minutes();
            $this->get(route('password.reset', ['token' => $notificacao->token, 'email' => $usuario->email]))
                ->assertRedirect(route('password.request'))->assertSessionHasErrors('email');
            $this->post(route('password.store'), ['token' => $notificacao->token, 'email' => $usuario->email,
                'password' => 'NovaSenha2026!', 'password_confirmation' => 'NovaSenha2026!'])
                ->assertSessionHasErrors('email');

            return true;
        });
    }

    public function test_link_invalido_ou_sem_email_nao_abre_formulario(): void
    {
        $usuario = User::factory()->create();
        $this->get(route('password.reset', ['token' => 'invalido', 'email' => $usuario->email]))
            ->assertRedirect(route('password.request'))->assertSessionHasErrors('email');
        $this->get(route('password.reset', ['token' => 'invalido']))
            ->assertRedirect(route('password.request'))->assertSessionHasErrors('email');
    }
}
