<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Two Factor Authentication - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-zinc-50 dark:bg-zinc-900">
    <div class="min-h-screen flex flex-col justify-center py-12 sm:px-6 lg:px-8">
        <div class="sm:mx-auto sm:w-full sm:max-w-md">
            <h2 class="mt-6 text-center text-3xl font-semibold text-zinc-900 dark:text-white">
                Two Factor Authentication
            </h2>
            <p class="mt-2 text-center text-sm text-zinc-600 dark:text-zinc-400" x-data="{ recovery: false }" x-show="!recovery">
                Please confirm access to your account by entering the authentication code provided by your authenticator application.
            </p>
            <p class="mt-2 text-center text-sm text-zinc-600 dark:text-zinc-400" x-data="{ recovery: false }" x-show="recovery" style="display: none;">
                Please confirm access to your account by entering one of your emergency recovery codes.
            </p>
        </div>

        <div class="mt-8 sm:mx-auto sm:w-full sm:max-w-md">
            <div class="bg-white dark:bg-zinc-800 py-8 px-4 shadow sm:rounded-lg sm:px-10">
                <form method="POST" action="{{ route('two-factor.login') }}" class="space-y-6" x-data="{ recovery: false }">
                    @csrf

                    <div x-show="!recovery">
                        <label for="code" class="block text-sm font-medium text-zinc-700 dark:text-zinc-300">
                            Authentication Code
                        </label>
                        <div class="mt-1">
                            <input
                                id="code"
                                name="code"
                                type="text"
                                inputmode="numeric"
                                autofocus
                                x-ref="code"
                                autocomplete="one-time-code"
                                class="appearance-none block w-full px-3 py-2 border border-zinc-300 dark:border-zinc-700 rounded-md shadow-sm placeholder-zinc-400 focus:outline-none focus:ring-zinc-500 focus:border-zinc-500 dark:bg-zinc-900 dark:text-white sm:text-sm"
                            />
                        </div>
                        @error('code')
                            <p class="mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div x-show="recovery" style="display: none;">
                        <label for="recovery_code" class="block text-sm font-medium text-zinc-700 dark:text-zinc-300">
                            Recovery Code
                        </label>
                        <div class="mt-1">
                            <input
                                id="recovery_code"
                                name="recovery_code"
                                type="text"
                                x-ref="recovery_code"
                                autocomplete="one-time-code"
                                class="appearance-none block w-full px-3 py-2 border border-zinc-300 dark:border-zinc-700 rounded-md shadow-sm placeholder-zinc-400 focus:outline-none focus:ring-zinc-500 focus:border-zinc-500 dark:bg-zinc-900 dark:text-white sm:text-sm"
                            />
                        </div>
                        @error('recovery_code')
                            <p class="mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <button
                            type="submit"
                            class="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-zinc-900 dark:bg-white dark:text-zinc-900 hover:bg-zinc-800 dark:hover:bg-zinc-100 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-zinc-500"
                        >
                            Login
                        </button>
                    </div>

                    <div class="flex items-center justify-center">
                        <button
                            type="button"
                            @click="
                                recovery = !recovery;
                                $nextTick(() => {
                                    if (recovery) {
                                        $refs.recovery_code.focus();
                                    } else {
                                        $refs.code.focus();
                                    }
                                })
                            "
                            class="text-sm font-medium text-zinc-600 dark:text-zinc-400 hover:text-zinc-500 dark:hover:text-zinc-300"
                        >
                            <span x-show="!recovery">Use a recovery code</span>
                            <span x-show="recovery" style="display: none;">Use an authentication code</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
