<?php

namespace App\Livewire;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class UserIndex extends Component
{
    public function render()
    {
        Gate::authorize('view-users');

        return view('livewire.user-index', ['users' => User::orderBy('name')->get()])->layout('layouts.app');
    }
}
