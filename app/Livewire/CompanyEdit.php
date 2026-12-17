<?php

namespace App\Livewire;

use App\Models\Company;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class CompanyEdit extends Component
{
    public Company $company;
    public string $name = '';
    public string $description = '';

    public function mount(Company $company): void
    {
        Gate::authorize('update', $company);
        $this->company = $company;
        $this->name = $company->name;
        $this->description = $company->description ?? '';
    }

    public function save(): void
    {
        Gate::authorize('update', $this->company);
        $this->company->update($this->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]));
        $this->redirectRoute('companies.index');
    }

    public function render()
    {
        return view('livewire.company-edit')->layout('layouts.app');
    }
}
