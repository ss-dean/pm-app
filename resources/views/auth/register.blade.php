<x-guest-layout>
    <div x-data="{ showPassword: false, showConfirmPassword: false }" class="flex flex-col gap-md">
        <div>
            <h1 class="font-title text-page-title text-text-primary">Create your account</h1>
            <p class="mt-xs font-body text-body text-text-secondary">
                Start with a free account — you can invite your team later.
            </p>
        </div>

        <form method="POST" action="{{ route('register') }}" class="flex flex-col gap-3">
            @csrf

            <!-- Name -->
            <div class="flex flex-col gap-xs">
                <label for="name" class="font-body text-body-medium text-text-primary">
                    {{ __('Full name') }}
                </label>
                <input
                    id="name"
                    name="name"
                    type="text"
                    value="{{ old('name') }}"
                    required
                    autofocus
                    autocomplete="name"
                    placeholder="Alex Chen"
                    @if ($errors->has('name')) aria-invalid="true" aria-describedby="name-error" @endif
                    class="h-[40px] px-sm rounded-control border {{ $errors->has('name') ? 'border-danger focus:ring-danger focus:border-danger' : 'border-border focus:ring-primary focus:border-primary' }} bg-surface font-body text-body text-text-primary placeholder:text-text-muted focus:outline-none focus:ring-2"
                />
                @if ($errors->has('name'))
                    <p id="name-error" class="font-metadata text-metadata font-normal tracking-normal text-danger-text">
                        {{ $errors->first('name') }}
                    </p>
                @endif
            </div>

            <!-- Email Address -->
            <div class="flex flex-col gap-xs">
                <label for="email" class="font-body text-body-medium text-text-primary">
                    {{ __('Work email') }}
                </label>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    required
                    autocomplete="username"
                    placeholder="alex@company.com"
                    @if ($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif
                    class="h-[40px] px-sm rounded-control border {{ $errors->has('email') ? 'border-danger focus:ring-danger focus:border-danger' : 'border-border focus:ring-primary focus:border-primary' }} bg-surface font-body text-body text-text-primary placeholder:text-text-muted focus:outline-none focus:ring-2"
                />
                @if ($errors->has('email'))
                    <p id="email-error" class="font-metadata text-metadata font-normal tracking-normal text-danger-text">
                        {{ $errors->first('email') }}
                    </p>
                @endif
            </div>

            <!-- Password -->
            <div class="flex flex-col gap-xs">
                <label for="password" class="font-body text-body-medium text-text-primary">
                    {{ __('Password') }}
                </label>
                <div class="relative">
                    <input
                        id="password"
                        name="password"
                        :type="showPassword ? 'text' : 'password'"
                        required
                        autocomplete="new-password"
                        placeholder="••••••••••••"
                        @if ($errors->has('password')) aria-invalid="true" aria-describedby="password-error" @endif
                        class="w-full h-[40px] pl-sm pr-10 rounded-control border {{ $errors->has('password') ? 'border-danger focus:ring-danger focus:border-danger' : 'border-border focus:ring-primary focus:border-primary' }} bg-surface font-body text-body text-text-primary placeholder:text-text-muted focus:outline-none focus:ring-2"
                    />
                    <button
                        type="button"
                        @click="showPassword = !showPassword"
                        :aria-label="showPassword ? 'Hide password' : 'Show password'"
                        class="absolute right-sm top-1/2 -translate-y-1/2 w-xl h-xl rounded-control text-text-secondary hover:text-text-primary flex items-center justify-center focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                    >
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true" x-text="showPassword ? 'visibility_off' : 'visibility'">visibility</span>
                    </button>
                </div>
                <p class="font-metadata text-metadata font-normal tracking-normal text-text-secondary">
                    At least 12 characters.
                </p>
                @if ($errors->has('password'))
                    <p id="password-error" class="font-metadata text-metadata font-normal tracking-normal text-danger-text">
                        {{ $errors->first('password') }}
                    </p>
                @endif
            </div>

            <!-- Confirm Password -->
            <div class="flex flex-col gap-xs">
                <label for="password_confirmation" class="font-body text-body-medium text-text-primary">
                    {{ __('Confirm password') }}
                </label>
                <div class="relative">
                    <input
                        id="password_confirmation"
                        name="password_confirmation"
                        :type="showConfirmPassword ? 'text' : 'password'"
                        required
                        autocomplete="new-password"
                        placeholder="••••••••••••"
                        @if ($errors->has('password_confirmation')) aria-invalid="true" aria-describedby="password-confirmation-error" @endif
                        class="w-full h-[40px] pl-sm pr-10 rounded-control border {{ $errors->has('password_confirmation') ? 'border-danger focus:ring-danger focus:border-danger' : 'border-border focus:ring-primary focus:border-primary' }} bg-surface font-body text-body text-text-primary placeholder:text-text-muted focus:outline-none focus:ring-2"
                    />
                    <button
                        type="button"
                        @click="showConfirmPassword = !showConfirmPassword"
                        :aria-label="showConfirmPassword ? 'Hide confirm password' : 'Show confirm password'"
                        class="absolute right-sm top-1/2 -translate-y-1/2 w-xl h-xl rounded-control text-text-secondary hover:text-text-primary flex items-center justify-center focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                    >
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true" x-text="showConfirmPassword ? 'visibility_off' : 'visibility'">visibility</span>
                    </button>
                </div>
                @if ($errors->has('password_confirmation'))
                    <p id="password-confirmation-error" class="font-metadata text-metadata font-normal tracking-normal text-danger-text">
                        {{ $errors->first('password_confirmation') }}
                    </p>
                @endif
            </div>

            <button
                type="submit"
                class="mt-xs w-full h-[44px] rounded-control bg-primary hover:bg-primary-hover text-on-primary font-body text-body-medium flex items-center justify-center transition-colors duration-state-change ease-state-change focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-hover focus-visible:ring-offset-2"
            >
                {{ __('Create account') }}
            </button>

            <p class="font-metadata text-metadata font-normal tracking-normal text-text-secondary text-center">
                Demo accounts are seeded — see README.
            </p>
        </form>

        <p class="pt-md border-t border-border font-body text-body text-text-secondary text-center">
            Already have an account?
            <a href="{{ route('login') }}" class="text-primary hover:underline font-body text-body-medium">Sign in</a>
        </p>
    </div>
</x-guest-layout>
