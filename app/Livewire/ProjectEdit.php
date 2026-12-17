<?php

namespace App\Livewire;

use App\Data\ProjectData;
use App\Models\Project;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;

class ProjectEdit extends Component
{
    public Project $project;

    public string $name = '';

    public string $description = '';

    public function mount(string $projectId): void
    {
        $this->project = Project::findOrFail($projectId);
        Gate::authorize('update', $this->project);
        $this->name = $this->project->name;
        $this->description = $this->project->description ?? '';
    }

    public function save(): void
    {
        Gate::authorize('update', $this->project);
        $data = ProjectData::fromValidated($this->validate(ProjectData::rules()));
        $this->project->update($data->toArray());
        session()->flash('status', 'Project updated.');
    }

    public function render()
    {
        return view('livewire.project-edit')->layout('layouts.app');
    }
}
