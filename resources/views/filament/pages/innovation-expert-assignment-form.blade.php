<x-filament-panels::page>
    <form wire:submit="save" style="display:grid;gap:1rem;max-width:52rem">
        {{ $this->form }}
        <div style="display:flex;gap:.5rem">
            <x-filament::button type="submit" wire:loading.attr="disabled" wire:target="save">Save assignments</x-filament::button>
            <x-filament::button tag="a" color="gray" :href="\App\Filament\Pages\ListInnovationExpertAssignments::getUrl()">Cancel</x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
