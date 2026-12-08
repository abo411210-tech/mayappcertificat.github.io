<x-guest-layout>
    <div class="mb-4 text-sm text-gray-600 dark:text-gray-400">
        Veuillez confirmer l'accès à votre compte en saisissant le code fourni par votre application d'authentification.
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('two-factor.login.store') }}" x-data="{ recovery: false }">
        @csrf

        <!-- Code d'authentification -->
        <div x-show="! recovery">
            <x-input-label for="code" value="Code" />
            <x-text-input id="code" class="block mt-1 w-full" type="text" inputmode="numeric"
                          name="code" autofocus autocomplete="one-time-code" />
            <x-input-error :messages="$errors->get('code')" class="mt-2" />
        </div>

        <!-- Code de récupération -->
        <div x-show="recovery" x-cloak>
            <x-input-label for="recovery_code" value="Code de récupération" />
            <x-text-input id="recovery_code" class="block mt-1 w-full" type="text"
                          name="recovery_code" autocomplete="one-time-code" />
            <x-input-error :messages="$errors->get('recovery_code')" class="mt-2" />
        </div>

        <div class="flex items-center justify-end mt-4">
            <button type="button"
                    class="text-sm text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-100 underline rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 dark:focus:ring-offset-gray-800"
                    x-on:click="recovery = ! recovery">
                <span x-show="! recovery">Utiliser un code de récupération</span>
                <span x-show="recovery" x-cloak>Utiliser un code d'authentification</span>
            </button>

            <x-primary-button class="ms-4">
                Se connecter
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
