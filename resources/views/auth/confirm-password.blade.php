<x-guest-layout title="Confirm your password" description="Re-enter your password to continue to this area.">
    <form method="POST" action="{{ route('password.confirm') }}" class="entry-auth-form">
        @csrf
        <div class="entry-field">
            <label for="password">{{ __('Password') }}</label>
            <input id="password" type="password" name="password" required autocomplete="current-password"
                @if($errors->has('password')) aria-invalid="true" aria-describedby="password-error" @endif>
            <x-input-error id="password-error" :messages="$errors->get('password')" />
        </div>
        <button type="submit" class="entry-button entry-button-primary entry-submit">{{ __('Confirm') }}</button>
    </form>
</x-guest-layout>
