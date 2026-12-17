<x-guest-layout title="Reset your password" description="Enter your academy email address and we’ll send you a password reset link.">
    <x-auth-session-status :status="session('status')" role="status" class="entry-auth-status" />
    <form method="POST" action="{{ route('password.email') }}" class="entry-auth-form">
        @csrf
        <div class="entry-field">
            <label for="email">{{ __('Email') }}</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="username"
                @if($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif>
            <x-input-error id="email-error" :messages="$errors->get('email')" />
        </div>
        <button type="submit" class="entry-button entry-button-primary entry-submit">{{ __('Email Password Reset Link') }}</button>
    </form>
    <p class="entry-auth-help"><a class="entry-text-link" href="{{ route('login') }}">Back to log in</a></p>
</x-guest-layout>
