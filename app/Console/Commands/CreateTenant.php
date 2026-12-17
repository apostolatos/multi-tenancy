<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class CreateTenant extends Command
{
    protected $signature = 'tenant:create {name} {domain}';

    protected $description = 'Create and migrate a tenant database';

    public function handle(): int
    {
        $name = $this->argument('name');
        $domain = strtolower($this->argument('domain'));

        if (! preg_match('/\A[a-z][a-z0-9_]{0,55}\z/', $name)
            || ! filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
            $this->error('Name must start with a lowercase letter and contain only lowercase letters, digits or underscores; domain must be a hostname.');
            return self::FAILURE;
        }

        $database = 'tenant_'.$name;
        if (Tenant::query()->where('domain', $domain)->orWhere('database', $database)->exists()) {
            $this->error('Tenant domain or database already exists.');
            return self::FAILURE;
        }

        // The identifier is restricted above; SQL parameters cannot bind identifiers.
        DB::connection('mysql')->statement("CREATE DATABASE `{$database}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $tenant = null;

        try {
            $tenant = Tenant::create(compact('name', 'domain', 'database'));
            $exitCode = $tenant->execute(fn () => $this->call('migrate', [
                '--database' => 'tenant',
                '--path' => 'database/migrations/tenant',
                '--force' => true,
            ]));
            if ($exitCode !== self::SUCCESS) {
                throw new \RuntimeException('Tenant migrations failed.');
            }
        } catch (Throwable $exception) {
            $tenant?->delete();
            DB::connection('mysql')->statement("DROP DATABASE `{$database}`");
            throw $exception;
        }

        $this->info("Tenant {$name} created for {$domain}.");
        return self::SUCCESS;
    }
}
