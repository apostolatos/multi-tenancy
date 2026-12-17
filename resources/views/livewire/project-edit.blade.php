<form wire:submit="save" class="space-y-4 p-6">
    <h1 class="text-xl">Edit project</h1>
    @if (session('status')) <p>{{ session('status') }}</p> @endif
    <div><x-input-label for="name" value="Name" /><x-text-input id="name" wire:model="name" /><x-input-error :messages="$errors->get('name')" /></div>
    <div><x-input-label for="description" value="Description" /><textarea id="description" wire:model="description"></textarea><x-input-error :messages="$errors->get('description')" /></div>
    <x-primary-button>Save</x-primary-button>
</form>
