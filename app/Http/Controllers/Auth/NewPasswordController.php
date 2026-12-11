<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class NewPasswordController extends Controller
{
    /**
     * Exibe a tela de redefinição da senha.
     */
    public function create(Request $request): View|RedirectResponse
    {
        $email = $request->query('email');
        $token = $request->route('token');
        $usuario = is_string($email) ? User::where('email', $email)->first() : null;
        if (! $usuario || ! is_string($token) || ! Password::tokenExists($usuario, $token)) {
            return redirect()->route('password.request')
                ->withErrors(['email' => __('passwords.token')]);
        }

        return view('auth.reset-password', ['request' => $request]);
    }

    /**
     * Processa a solicitação de nova senha.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        // Tenta redefinir a senha do usuário. Se a operação for bem-sucedida,
        // atualiza o cadastro e salva a nova senha no banco de dados.
        // Em caso de erro, retorna a mensagem correspondente.
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user) use ($request) {
                $user->forceFill([
                    'password' => Hash::make($request->password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        // Após redefinir a senha, encaminha o usuário para a tela de login.
        // Se ocorrer um erro, retorna à tela anterior
        // com a mensagem para que o usuário possa corrigir os dados.
        return $status == Password::PASSWORD_RESET
                    ? redirect()->route('login')->with('status', __($status))
                    : back()->withInput($request->only('email'))
                        ->withErrors(['email' => __($status)]);
    }
}
