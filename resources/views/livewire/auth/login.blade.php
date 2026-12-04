<?php

use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Validate;
use Livewire\Volt\Component;

new #[Layout('components.layouts.auth')] class extends Component {
    #[Validate('required|string|email')]
    public string $email = '';

    #[Validate('required|string')]
    public string $password = '';

    public bool $remember = false;

    /**
     * Handle an incoming authentication request.
     */
    public function login(): void
    {
        $this->validate();

        $this->ensureIsNotRateLimited();

        if (! Auth::attempt(['email' => $this->email, 'password' => $this->password], $this->remember)) {
            RateLimiter::hit($this->throttleKey());

            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());
        Session::regenerate();

        $this->redirectIntended(default: route('dashboard', absolute: false), navigate: true);
    }

    /**
     * Ensure the authentication request is not rate limited.
     */
    protected function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), 5)) {
            return;
        }

        event(new Lockout(request()));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'email' => __('auth.throttle', [
                'seconds' => $seconds,
                'minutes' => ceil($seconds / 60),
            ]),
        ]);
    }

    /**
     * Get the authentication rate limiting throttle key.
     */
    protected function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->email).'|'.request()->ip());
    }
}; ?>

<div class="flex flex-col gap-6">

    <!-- Judul Login -->
    <div class="text-center">
        <h2 class="text-2xl font-bold text-white">
            Selamat Datang!
        </h2>

        <p class="mt-2 text-sm text-neutral-400">
            Silakan masuk ke akun Gudang Warung Jajan.
        </p>
    </div>

    <!-- Pesan Status -->
    <x-auth-session-status
        class="text-center"
        :status="session('status')"
    />

    <!-- Form Login -->
    <form wire:submit="login" class="flex flex-col gap-5">

        <!-- Email -->
        <div>
            <label class="mb-2 block text-sm font-medium text-neutral-300">
                Alamat Email
            </label>

            <flux:input
                wire:model="email"
                type="email"
                name="email"
                required
                autofocus
                autocomplete="email"
                placeholder="email@example.com"
            />
        </div>

        <!-- Password -->
        <div>
            <div class="mb-2 flex items-center justify-between">
                <label class="text-sm font-medium text-neutral-300">
                    Password
                </label>

                @if (Route::has('password.request'))
                    <x-text-link href="{{ route('password.request') }}">
                        Lupa password?
                    </x-text-link>
                @endif
            </div>

            <flux:input
                wire:model="password"
                type="password"
                name="password"
                required
                autocomplete="current-password"
                placeholder="Masukkan password"
            />
        </div>

        <!-- Ingat Saya -->
        <flux:checkbox
            wire:model="remember"
            label="Ingat saya"
        />

        <!-- Tombol Login -->
        <flux:button
            variant="primary"
            type="submit"
            class="w-full !bg-blue-600 !text-white hover:!bg-blue-700"
        >
            Masuk ke Akun
        </flux:button>

    </form>

    <!-- Registrasi -->
    <div class="border-t border-neutral-700 pt-5 text-center text-sm text-neutral-400">
        Belum punya akun?

        <x-text-link href="{{ route('register') }}">
            Daftar sekarang
        </x-text-link>
    </div>

</div>
