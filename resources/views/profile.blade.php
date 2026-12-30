<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-base-content leading-tight">
            {{ __('Profile') }}
        </h2>
    </x-slot>

    <div class="py-6 px-4 w-full">
        <div class="space-y-4">
            <div class="card bg-base-200/75 backdrop-blur-md border border-white/10 shadow-xl">
                <div class="card-body p-5">
                    <livewire:profile.update-profile-information-form />
                </div>
            </div>

            <div class="card bg-base-200/75 backdrop-blur-md border border-white/10 shadow-xl">
                <div class="card-body p-5">
                    <livewire:profile.update-password-form />
                </div>
            </div>

            <div class="card bg-base-200/75 backdrop-blur-md border border-white/10 shadow-xl">
                <div class="card-body p-5">
                    <livewire:profile.delete-user-form />
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
