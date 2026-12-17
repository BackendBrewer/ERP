<x-guest-layout title="Create your account" description="Enter your details to set up your academy access.">
    <form method="POST" action="{{ route('register') }}" class="entry-auth-form">
        @csrf
        <div class="entry-field">
            <label for="name">{{ __('Name') }}</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" required autocomplete="name"
                @if($errors->has('name')) aria-invalid="true" aria-describedby="name-error" @endif>
            <x-input-error id="name-error" :messages="$errors->get('name')" />
        </div>
        <div class="entry-field">
            <label for="email">{{ __('Email') }}</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="username"
                @if($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif>
            <x-input-error id="email-error" :messages="$errors->get('email')" />
        </div>
        <div class="entry-field">
            <label for="password">{{ __('Password') }}</label>
            <input id="password" type="password" name="password" required autocomplete="new-password"
                @if($errors->has('password')) aria-invalid="true" aria-describedby="password-error" @endif>
            <x-input-error id="password-error" :messages="$errors->get('password')" />
        </div>
        <div class="entry-field">
            <label for="password_confirmation">{{ __('Confirm Password') }}</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                @if($errors->has('password_confirmation')) aria-invalid="true" aria-describedby="password_confirmation-error" @endif>
            <x-input-error id="password_confirmation-error" :messages="$errors->get('password_confirmation')" />
        </div>
        <button type="submit" class="entry-button entry-button-primary entry-submit">{{ __('Register') }}</button>
    </form>
    <p class="entry-auth-help"><a class="entry-text-link" href="{{ route('login') }}">{{ __('Already registered?') }}</a></p>
</x-guest-layout>
