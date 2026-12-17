<x-guest-layout title="Verify your email" description="Check your inbox and follow the verification link before you open your academy workspace.">
    @if(session('status') === 'verification-link-sent')
        <p class="entry-auth-status" role="status">{{ __('A new verification link has been sent to the email address you provided during registration.') }}</p>
    @endif

    <form method="POST" action="{{ route('verification.send') }}" class="entry-auth-form">
        @csrf
        <button type="submit" class="entry-button entry-button-primary entry-submit">{{ __('Resend Verification Email') }}</button>
    </form>
    <form method="POST" action="{{ route('logout') }}" class="entry-auth-help">
        @csrf
        <button type="submit" class="entry-text-link">{{ __('Log Out') }}</button>
    </form>
</x-guest-layout>
