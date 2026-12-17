<?php

namespace App\Livewire;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rules\Password;
use Livewire\Component;

class UserCreate extends Component
{
    public string $name = '';
    public string $email = '';
    public string $password = '';

    public function mount(): void
    {
        Gate::authorize('create', User::class);
    }

    public function save(): void
    {
        Gate::authorize('create', User::class);
        User::create($this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', Password::defaults()],
        ]));
        $this->reset('password');
        $this->redirectRoute('users.index');
    }

    public function render()
    {
        return view('livewire.user-create')->layout('layouts.app');
    }
}
