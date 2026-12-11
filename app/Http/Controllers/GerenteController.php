<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class GerenteController extends Controller
{
    public function index(): View
    {
        Gate::authorize('gerenciar-gerentes');

        return view('gerentes.index', ['gerentes' => User::where('perfil', 'gerente')->latest('id')->paginate(15)]);
    }

    public function create(): View
    {
        Gate::authorize('gerenciar-gerentes');

        return view('gerentes.create');
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('gerenciar-gerentes');
        if (is_string($request->input('email'))) $request->merge(['email' => mb_strtolower(trim($request->input('email')))]);
        if (is_string($request->input('name'))) $request->merge(['name' => trim($request->input('name'))]);
        $dados = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['bail', 'required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:128', 'confirmed'],
        ], [
            'name.required' => 'Informe o nome do gerente.',
            'email.required' => 'Informe o e-mail de acesso.',
            'email.email' => 'Informe um e-mail válido.',
            'email.unique' => 'Este e-mail já está cadastrado.',
            'password.required' => 'Informe a senha de acesso.',
            'password.min' => 'A senha deve ter pelo menos 8 caracteres.',
            'password.confirmed' => 'A confirmação da senha não confere.',
        ]);

        // Perfil e situação são definidos no servidor; a model criptografa a senha com hash.
        User::create([...$dados, 'perfil' => 'gerente', 'ativo' => true]);

        return redirect()->route('gerentes.index')->with('success', 'Conta de gerente criada com sucesso.');
    }
}
