<form wire:submit="save" class="space-y-4 p-6">
    <h1 class="text-xl">Create user</h1>
    <div><x-input-label for="name" value="Name" /><x-text-input id="name" wire:model="name" /><x-input-error :messages="$errors->get('name')" /></div>
    <div><x-input-label for="email" value="Email" /><x-text-input id="email" type="email" wire:model="email" /><x-input-error :messages="$errors->get('email')" /></div>
    <div><x-input-label for="password" value="Password" /><x-text-input id="password" type="password" wire:model="password" /><x-input-error :messages="$errors->get('password')" /></div>
    <x-primary-button>Save</x-primary-button>
</form>
