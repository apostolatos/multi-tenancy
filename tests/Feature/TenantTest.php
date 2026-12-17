<?php

use App\Models\Company;
use App\Models\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

test('unknown tenant hosts are rejected', function () {
    $this->get('http://unknown.localhost/login')->assertNotFound();
});

test('a session from another tenant is invalidated', function () {
    $this->withSession(['tenant_id' => 'another-tenant', 'private_value' => 'secret'])
        ->get('/login')
        ->assertOk()
        ->assertSessionMissing('private_value')
        ->assertSessionHas('tenant_id', (string) Tenant::where('domain', 'localhost')->firstOrFail()->id);
});

test('tenant databases contain separate company data', function () {
    $name = 'test_'.strtolower(Str::random(12));
    $domain = str_replace('_', '-', $name).'.localhost';
    $database = 'tenant_'.$name;
    $created = false;
    Company::create(['name' => 'First tenant']);
    Permission::create(['name' => 'private']);
    expect(app(PermissionRegistrar::class)->getPermissions()->contains('name', 'private'))->toBeTrue();

    try {
        $this->artisan('tenant:create', compact('name', 'domain'))->assertSuccessful();
        $created = true;
        $other = Tenant::where('domain', $domain)->firstOrFail();
        expect($other->execute(fn () => Company::count()))->toBe(0);
        expect($other->execute(fn () => app(PermissionRegistrar::class)->getPermissions()->contains('name', 'private')))->toBeFalse();
        expect(Company::count())->toBe(1);
        expect(app(PermissionRegistrar::class)->getPermissions()->contains('name', 'private'))->toBeTrue();
    } finally {
        if ($created) {
            Tenant::where('domain', $domain)->delete();
            DB::connection('mysql')->statement("DROP DATABASE `{$database}`");
        }
    }
});

test('tenant names cannot contain SQL identifiers', function () {
    $this->artisan('tenant:create', ['name' => 'bad-name', 'domain' => 'bad.localhost'])
        ->assertFailed();
});


test('requests use the database for their host and clear the tenant afterwards', function () {
    $name = 'test_'.strtolower(Str::random(12));
    $domain = str_replace('_', '-', $name).'.localhost';
    $database = 'tenant_'.$name;
    $created = false;
    Company::create(['name' => 'First tenant']);

    try {
        $this->artisan('tenant:create', compact('name', 'domain'))->assertSuccessful();
        $created = true;
        $other = Tenant::where('domain', $domain)->firstOrFail();
        $other->execute(fn () => Company::create(['name' => 'Second tenant']));

        \Illuminate\Support\Facades\Route::middleware('web')->get('/_tenant-test', fn () => Company::pluck('name'));

        $this->get('http://localhost/_tenant-test')->assertOk()->assertExactJson(['First tenant']);
        expect(Tenant::current())->toBeNull();
        $this->get('http://'.$domain.'/_tenant-test')->assertOk()->assertExactJson(['Second tenant']);
        expect(Tenant::current())->toBeNull();
        $this->get('http://unknown.localhost/_tenant-test')->assertNotFound();
        expect(Tenant::current())->toBeNull();
    } finally {
        if ($created) {
            Tenant::where('domain', $domain)->delete();
            DB::connection('mysql')->statement("DROP DATABASE `{$database}`");
        }
    }
});
