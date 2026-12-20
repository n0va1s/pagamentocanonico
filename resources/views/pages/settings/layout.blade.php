@props([
    'heading' => '',
    'subheading' => '',
])

@php
    $isProfile = request()->routeIs('profile.edit');
    $isSecurity = request()->routeIs('security.edit');
    $isAppearance = request()->routeIs('appearance.edit');
@endphp

<div class="mx-auto w-full max-w-2xl space-y-5">
    <nav
        aria-label="{{ __('Settings') }}"
        class="grid grid-cols-3 gap-1 rounded-box border border-base-300 bg-base-100 p-1"
    >
        <a
            href="{{ route('profile.edit') }}"
            wire:navigate
            @if($isProfile) aria-current="page" @endif
            class="flex min-h-11 items-center justify-center rounded-lg px-2 text-center text-xs font-medium transition sm:text-sm {{ $isProfile ? 'bg-primary font-semibold text-primary-content shadow-xs' : 'text-base-content/75 hover:bg-base-200 hover:text-base-content' }}"
        >
            {{ __('Profile') }}
        </a>
        <a
            href="{{ route('security.edit') }}"
            wire:navigate
            @if($isSecurity) aria-current="page" @endif
            class="flex min-h-11 items-center justify-center rounded-lg px-2 text-center text-xs font-medium transition sm:text-sm {{ $isSecurity ? 'bg-primary font-semibold text-primary-content shadow-xs' : 'text-base-content/75 hover:bg-base-200 hover:text-base-content' }}"
        >
            {{ __('Security') }}
        </a>
        <a
            href="{{ route('appearance.edit') }}"
            wire:navigate
            @if($isAppearance) aria-current="page" @endif
            class="flex min-h-11 items-center justify-center rounded-lg px-2 text-center text-xs font-medium transition sm:text-sm {{ $isAppearance ? 'bg-primary font-semibold text-primary-content shadow-xs' : 'text-base-content/75 hover:bg-base-200 hover:text-base-content' }}"
        >
            {{ __('Appearance') }}
        </a>
    </nav>

    <div class="card border border-base-300 bg-base-100">
        <div class="card-body gap-4 p-5 sm:p-6">
            @if($heading || $subheading)
                <div class="border-b border-base-300 pb-4">
                    @if($heading)
                        <h2 class="text-lg font-bold text-base-content">{{ $heading }}</h2>
                    @endif
                    @if($subheading)
                        <p class="mt-1 text-sm text-base-content/70">{{ $subheading }}</p>
                    @endif
                </div>
            @endif

            <div class="w-full">
                {{ $slot }}
            </div>
        </div>
    </div>
</div>
