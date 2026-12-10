<x-app-layout title="Profile">
    <x-slot name="header">
        <h1 class="portal-heading">
            {{ __('Profile') }}
        </h1>
    </x-slot>

    <div>
        <div class="min-w-0 space-y-6">
            <div class="portal-panel p-4 sm:p-8 transition-colors">
                <div class="portal-profile-section">
                    @include('profile.partials.update-profile-information-form')
                </div>
            </div>
            @if(Auth::user()->hasRole('Superadmin'))
            <div class="portal-panel p-4 sm:p-8 transition-colors">
                <div class="portal-profile-section">
                    @include('profile.partials.update-password-form')
                </div>
            </div>

            <div class="portal-panel p-4 sm:p-8 transition-colors">
                <div class="portal-profile-section">
                    @include('profile.partials.delete-user-form')
                </div>
            </div>
            @endif
        </div>
    </div>
</x-app-layout>