<div>
    @if ($submitted)
        <x-filament::section>
            Your registration has been submitted. <a href="{{ route('filament.admin.auth.login') }}" class="font-semibold text-primary-600 hover:text-primary-500 dark:text-primary-400 dark:hover:text-primary-300">Proceed to login.</a>
        </x-filament::section>
    @elseif ($cardId === null)
        <x-filament::section>
            A valid, available staff card is required. Please request a registration link with an available card.
        </x-filament::section>
    @else
        <form wire:submit="create" class="space-y-6">
            {{ $this->form }}

            <x-filament::button type="submit" wire:loading.attr="disabled" wire:target="create">
                Create account
            </x-filament::button>
        </form>
    @endif
</div>
