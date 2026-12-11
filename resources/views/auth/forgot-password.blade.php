<x-guest-layout>
    <div class="mb-4 text-sm text-gray-600">
        Informe o e-mail da sua conta para receber um link de redefinição de senha.
    </div>

    <!-- Estado da sessão -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <!-- Endereço de e-mail -->
        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1 w-full" type="email" name="email" :value="old('email')" required autofocus />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end mt-4">
            <x-primary-button>
                Enviar link
            </x-primary-button>
        </div>
        <a href="{{ route('login') }}" class="inline-block text-sm text-blue-600 underline mt-4">Voltar ao login</a>
    </form>
</x-guest-layout>
