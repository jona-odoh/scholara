<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">Two-Factor Authentication (Email / SMS OTP)</x-slot>
        <label style="display: flex; align-items: center; gap: 0.6rem; margin-bottom: 1rem;">
            <input type="checkbox" wire:model="enabled">
            <span>Require a 6-digit verification code when signing in</span>
        </label>
        <x-filament::button wire:click="save" color="primary">Save Security Preference</x-filament::button>
    </x-filament::section>
</x-filament-panels::page>
