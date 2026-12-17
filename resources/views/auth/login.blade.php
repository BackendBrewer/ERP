<x-portal-entry title="Log in" centered>
    <x-slot:action>
        <a class="entry-text-link entry-header-action" href="{{ url('/') }}">Back to home <span aria-hidden="true">↗</span></a>
    </x-slot:action>

    <div class="entry-auth-split">
        <section class="entry-auth-card" aria-labelledby="login-heading">
            <p class="entry-eyebrow"><span aria-hidden="true"></span> Academy portal</p>
            <h1 id="login-heading">{{ __('Log in') }}</h1>
            <p class="entry-auth-intro">Use your academy account to access your workspace.</p>

            <x-auth-session-status :status="session('status')" role="status" class="entry-auth-status" />

            <form method="POST" action="{{ route('login.attempt') }}" class="entry-auth-form">
                @csrf

                <div class="entry-field">
                    <label for="email">{{ __('Email') }}</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="username"
                        @if($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif>
                    <x-input-error id="email-error" :messages="$errors->get('email')" />
                </div>

                <div class="entry-field">
                    <label for="password">{{ __('Password') }}</label>
                    <input id="password" type="password" name="password" required autocomplete="current-password"
                        @if($errors->has('password')) aria-invalid="true" aria-describedby="password-error" @endif>
                    <x-input-error id="password-error" :messages="$errors->get('password')" />
                </div>

                <div class="entry-auth-options">
                    <label for="remember_me">
                        <input id="remember_me" type="checkbox" name="remember" @checked(old('remember'))>
                        {{ __('Remember me') }}
                    </label>
                    @if(Route::has('password.request'))
                        <a class="entry-text-link" href="{{ route('password.request') }}">{{ __('Forgot your password?') }}</a>
                    @endif
                </div>

                <button type="submit" class="entry-button entry-button-primary entry-submit">
                    {{ __('Log in') }} <x-dashboard.icon name="arrow" />
                </button>
            </form>

            <p class="entry-auth-help">Need an account? Contact your academy administrator.</p>
        </section>

        <aside class="entry-auth-aside" aria-labelledby="workspace-heading">
            <span class="entry-aside-icon"><x-dashboard.icon name="graduation" /></span>
            <p class="entry-aside-label">Your academy workspace</p>
            <h2 id="workspace-heading">Pick up where the day left off.</h2>
            <p>Open the tools assigned to your role, from the morning register to closing time.</p>
            <ul>
                <li><x-dashboard.icon name="inbox" /> Admissions &amp; records</li>
                <li><x-dashboard.icon name="calendar" /> Attendance &amp; exams</li>
                <li><x-dashboard.icon name="book" /> Fees &amp; daily closing</li>
            </ul>
        </aside>
    </div>
</x-portal-entry>
