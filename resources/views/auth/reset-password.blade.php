<x-guest-layout title="Choose a new password" description="Use the academy email address you requested the reset link with.">
    <form method="POST" action="{{ route('password.store') }}" class="entry-auth-form">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <div class="entry-field">
            <label for="email">{{ __('Email') }}</label>
            <input id="email" type="email" name="email" value="{{ old('email', $request->email) }}" required autocomplete="username"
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
        <button type="submit" class="entry-button entry-button-primary entry-submit">{{ __('Reset Password') }}</button>
    </form>
</x-guest-layout>
