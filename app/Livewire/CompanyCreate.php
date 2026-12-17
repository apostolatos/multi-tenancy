<?php

namespace App\Livewire;

use App\Models\Company;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class CompanyCreate extends Component
{
    public string $name = '';
    public string $description = '';

    public function mount(): void
    {
        Gate::authorize('create', Company::class);
    }

    public function save(): void
    {
        Gate::authorize('create', Company::class);
        Company::create($this->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]));
        $this->redirectRoute('companies.index');
    }

    public function render()
    {
        return view('livewire.company-create')->layout('layouts.app');
    }
}
