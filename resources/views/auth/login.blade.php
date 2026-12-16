<x-portal-entry title="Log in" centered>
    <section class="portal-panel portal-entry-login" aria-labelledby="login-heading">
        <header>
            <span class="dashboard-icon-box"><x-dashboard.icon name="graduation" /></span>
            <h1 id="login-heading" class="portal-heading">{{ __('Log in') }}</h1>
        </header>

        <x-auth-session-status :status="session('status')" role="status" />

        <form method="POST" action="{{ route('login.attempt') }}">
            @csrf

            <div class="portal-entry-field">
                <label for="email">{{ __('Email') }}</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                    @if($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif>
                <x-input-error id="email-error" :messages="$errors->get('email')" />
            </div>

            <div class="portal-entry-field">
                <label for="password">{{ __('Password') }}</label>
                <input id="password" type="password" name="password" required autocomplete="current-password"
                    @if($errors->has('password')) aria-invalid="true" aria-describedby="password-error" @endif>
                <x-input-error id="password-error" :messages="$errors->get('password')" />
            </div>

            <div class="portal-entry-login-options">
                <label for="remember_me">
                    <input id="remember_me" type="checkbox" name="remember" @checked(old('remember'))>
                    {{ __('Remember me') }}
                </label>
                @if(Route::has('password.request'))
                    <a href="{{ route('password.request') }}">{{ __('Forgot your password?') }}</a>
                @endif
            </div>

            <button type="submit" class="portal-action portal-action-primary portal-entry-login-submit px-5 py-3">
                {{ __('Log in') }} <x-dashboard.icon name="arrow" />
            </button>
        </form>
    </section>
</x-portal-entry>
