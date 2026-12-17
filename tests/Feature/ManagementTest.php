<?php

use App\Livewire\CompanyCreate;
use App\Livewire\CompanyEdit;
use App\Livewire\CompanyIndex;
use App\Livewire\ProjectEdit;
use App\Livewire\UserCreate;
use App\Models\Company;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

test('only an administrator can create a company', function () {
    Role::create(['name' => 'admin']);
    $user = User::factory()->create();
    $this->actingAs($user);
    Livewire::test(CompanyCreate::class)->assertForbidden();

    $user->assignRole('admin');
    Livewire::test(CompanyCreate::class)
        ->set('name', 'Example company')
        ->call('save')
        ->assertHasNoErrors();
    $this->assertDatabaseHas('companies', ['name' => 'Example company']);
});

test('administrators can create users with hashed passwords', function () {
    Role::create(['name' => 'admin']);
    $admin = User::factory()->create()->assignRole('admin');
    $this->actingAs($admin);
    Livewire::test(UserCreate::class)
        ->set('name', 'New user')->set('email', 'new@example.com')
        ->set('password', 'a-long-password')->call('save')->assertHasNoErrors();
    expect(Hash::check('a-long-password', User::where('email', 'new@example.com')->firstOrFail()->password))->toBeTrue();
});

test('moderators see only their assigned companies', function () {
    Role::create(['name' => 'moderator']);
    $moderator = User::factory()->create()->assignRole('moderator');
    $assigned = Company::create(['name' => 'Assigned company']);
    Company::create(['name' => 'Other company']);
    $moderator->companies()->attach($assigned);

    $this->actingAs($moderator);
    Livewire::test(CompanyIndex::class)->assertSee('Assigned company')->assertDontSee('Other company');
});

test('only a project creator or administrator can edit it', function () {
    $creator = User::factory()->create();
    $other = User::factory()->create();
    $company = Company::create(['name' => 'Company']);
    $project = Project::create(['name' => 'Original', 'company_id' => $company->id, 'creator_id' => $creator->id]);

    $this->actingAs($other);
    Livewire::test(ProjectEdit::class, ['projectId' => (string) $project->id])->assertForbidden();
    $this->actingAs($creator);
    Livewire::test(ProjectEdit::class, ['projectId' => (string) $project->id])
        ->set('name', 'Updated')->call('save')->assertHasNoErrors();
    expect($project->fresh()->name)->toBe('Updated');
});


test('company updates validate and save the shared company data', function () {
    Role::create(['name' => 'admin']);
    $admin = User::factory()->create()->assignRole('admin');
    $company = Company::create(['name' => 'Original', 'description' => 'Before']);

    $this->actingAs($admin);
    Livewire::test(CompanyEdit::class, ['company' => $company])
        ->set('name', '')->call('save')->assertHasErrors(['name' => 'required'])
        ->set('name', 'Updated')->set('description', 'After')->call('save')->assertHasNoErrors();

    $this->assertDatabaseHas('companies', ['id' => $company->id, 'name' => 'Updated', 'description' => 'After']);
});
