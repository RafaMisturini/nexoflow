<x-guest-layout>
    <!-- Estado da sessão -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <!-- Endereço de e-mail -->
        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Senha -->
        <div class="mt-4" x-data="{ mostrarSenha: false }">
            <x-input-label for="password" :value="__('Password')" />

            <div class="relative mt-1">
            <x-text-input id="password" class="block w-full pr-12"
                            type="password"
                            x-bind:type="mostrarSenha ? 'text' : 'password'"
                            name="password"
                            required autocomplete="current-password" />

            <button type="button" class="absolute inset-y-0 right-0 px-3 flex items-center text-gray-500 hover:text-blue-600"
                    @click="mostrarSenha = !mostrarSenha"
                    :aria-pressed="mostrarSenha" aria-controls="password"
                    :aria-label="mostrarSenha ? 'Ocultar senha' : 'Mostrar senha'">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z" />
                    <circle cx="12" cy="12" r="3" />
                    <path x-show="mostrarSenha" style="display: none" d="m3 3 18 18" />
                </svg>
            </button>
            </div>

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Lembrar acesso -->
        <div class="block mt-4">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me" type="checkbox" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" name="remember">
                <span class="ms-2 text-sm text-gray-600">{{ __('Remember me') }}</span>
            </label>
        </div>

        <div class="flex items-center justify-end mt-4">

            <x-primary-button class="ms-3">
                {{ __('Log in') }}
            </x-primary-button>
        </div>
        <p class="mt-4 text-sm">
            <a href="{{ route('password.request') }}" class="text-blue-600 underline">Esqueci minha senha</a>
        </p>
    </form>
</x-guest-layout>
