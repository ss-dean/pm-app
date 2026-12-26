<x-guest-layout>
    <div x-data="{ showPassword: false }" class="flex flex-col gap-lg">
        <!-- Brand & Heading -->
        <header class="flex items-center gap-sm">
            <div class="w-xl h-xl rounded-card bg-primary flex items-center justify-center text-on-primary shrink-0">
                <span class="material-symbols-outlined text-section" aria-hidden="true">deployed_code</span>
            </div>
            <div>
                <h1 class="font-title text-page-title text-text-primary">Sign in</h1>
                <p class="font-body text-body text-text-secondary">Nexus</p>
            </div>
        </header>

        <!-- Session Status -->
        @if (session('status'))
            <div class="rounded-control bg-success-subtle px-md py-sm font-body text-body-medium text-success">
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}" class="flex flex-col gap-md">
            @csrf

            <!-- Email Address -->
            <div class="flex flex-col gap-xs">
                <label for="email" class="font-metadata text-metadata uppercase text-text-secondary">
                    {{ __('Email') }}
                </label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    required
                    autofocus
                    autocomplete="username"
                    @if ($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif
                    class="w-full h-[40px] px-md py-sm rounded-control border {{ $errors->has('email') ? 'border-danger focus:ring-danger focus:border-danger' : 'border-border focus:ring-primary focus:border-primary' }} bg-surface text-text-primary font-body text-body placeholder:text-text-muted focus:outline-none focus:ring-2 focus:ring-offset-2"
                />
                @if ($errors->has('email'))
                    <p id="email-error" class="font-metadata text-metadata font-normal tracking-normal text-danger-text">
                        {{ $errors->first('email') }}
                    </p>
                @endif
            </div>

            <!-- Password -->
            <div class="flex flex-col gap-xs">
                <div class="flex items-center justify-between gap-sm">
                    <label for="password" class="font-metadata text-metadata uppercase text-text-secondary">
                        {{ __('Password') }}
                    </label>
                    @if (Route::has('password.request'))
                        <a
                            href="{{ route('password.request') }}"
                            class="font-metadata text-metadata font-normal tracking-normal text-primary hover:underline rounded-chip focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                        >
                            {{ __('Forgot your password?') }}
                        </a>
                    @endif
                </div>
                <div class="relative">
                    <input
                        id="password"
                        name="password"
                        :type="showPassword ? 'text' : 'password'"
                        required
                        autocomplete="current-password"
                        @if ($errors->has('password')) aria-invalid="true" aria-describedby="password-error" @endif
                        class="w-full h-[40px] pl-md pr-10 py-sm rounded-control border {{ $errors->has('password') ? 'border-danger focus:ring-danger focus:border-danger' : 'border-border focus:ring-primary focus:border-primary' }} bg-surface text-text-primary font-body text-body placeholder:text-text-muted focus:outline-none focus:ring-2 focus:ring-offset-2"
                    />
                    <button
                        type="button"
                        @click="showPassword = !showPassword"
                        :aria-label="showPassword ? 'Hide password' : 'Show password'"
                        class="absolute right-sm top-1/2 -translate-y-1/2 w-lg h-lg flex items-center justify-center rounded-chip text-text-secondary hover:text-text-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                    >
                        <span class="material-symbols-outlined text-section" aria-hidden="true" x-text="showPassword ? 'visibility_off' : 'visibility'">visibility</span>
                    </button>
                </div>
                @if ($errors->has('password'))
                    <p id="password-error" class="font-metadata text-metadata font-normal tracking-normal text-danger-text">
                        {{ $errors->first('password') }}
                    </p>
                @endif
            </div>

            <!-- Remember Me -->
            <div class="flex items-center">
                <label for="remember_me" class="inline-flex items-center gap-sm cursor-pointer">
                    <input
                        id="remember_me"
                        type="checkbox"
                        name="remember"
                        class="rounded-chip border-border-strong text-primary focus:ring-primary"
                    >
                    <span class="font-body text-body text-text-secondary">{{ __('Remember me') }}</span>
                </label>
            </div>

            <button
                type="submit"
                class="w-full h-[40px] inline-flex items-center justify-center px-md py-sm rounded-control bg-primary text-on-primary hover:bg-primary-hover font-body text-body-medium focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-hover focus-visible:ring-offset-2 transition-colors duration-state-change ease-state-change"
            >
                {{ __('Sign in') }}
            </button>

            <p class="font-metadata text-metadata font-normal tracking-normal text-text-secondary text-center">
                Demo accounts are seeded — see README.
            </p>
        </form>

        @if (Route::has('register'))
            <p class="pt-md border-t border-border font-body text-body text-text-secondary text-center">
                Don't have an account?
                <a href="{{ route('register') }}" class="text-primary hover:underline font-body text-body-medium">Sign up</a>
            </p>
        @endif
    </div>
</x-guest-layout>
