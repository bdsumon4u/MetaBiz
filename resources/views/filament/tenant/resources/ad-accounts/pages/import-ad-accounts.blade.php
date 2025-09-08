<x-filament-panels::page>
    <div wire:loading.delay class="bg-gray-900 bg-opacity-50 flex items-center justify-center">
        <div class="bg-white rounded-md p-6 flex items-center space-x-3">
            <div class="animate-spin rounded-full h-6 w-6 border-b-2 border-primary-600"></div>
            <span class="text-gray-700 font-medium">Loading ad accounts from Facebook...</span>
        </div>
    </div>

    {{ $this->form }}

    <x-filament-actions::modals />
</x-filament-panels::page>
