<?php

namespace App\Livewire;

use App\Data\CompanyData;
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
        $data = CompanyData::fromValidated($this->validate(CompanyData::rules()));
        Company::create($data->toArray());
        $this->redirectRoute('companies.index');
    }

    public function render()
    {
        return view('livewire.company-create')->layout('layouts.app');
    }
}
